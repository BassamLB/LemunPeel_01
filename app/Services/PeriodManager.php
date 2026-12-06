<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BillingPeriod;
use App\Models\Client;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PeriodManager
{
    public function __construct(private DeliverableCounter $counter) {}

    /** Period boundaries for a date given the client's billing day. */
    public function boundsFor(Client $client, Carbon $date): array
    {
        $day = max(1, min(28, $client->billing_day));
        $start = $date->copy()->startOfDay()->day(1)->addDays($day - 1);
        if ($start->gt($date)) {
            $start->subMonthNoOverflow();
        }

        return [$start, $start->copy()->addMonthNoOverflow()->subDay()];
    }

    /** Find or create the billing period containing $date, snapshotting targets from the active agreement. */
    public function periodFor(Client $client, Carbon|string|null $date = null): ?BillingPeriod
    {
        $date = $date ? Carbon::parse($date) : now();
        $existing = $client->periods()->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date)->first();
        if ($existing) {
            return $existing;
        }

        $agreement = $client->activeAgreement()->with('items')->first();
        if (! $agreement) {
            return null;
        }

        [$start, $end] = $this->boundsFor($client, $date);

        return DB::transaction(function () use ($client, $agreement, $start, $end) {
            $previous = $client->periods()->whereDate('ends_on', '<', $start)->with('targets')->first();

            $period = BillingPeriod::create([
                'client_id' => $client->id,
                'agreement_id' => $agreement->id,
                'starts_on' => $start,
                'ends_on' => $end,
            ]);
            $this->snapshotTargets($period, $previous);
            ActivityLog::record('period.created', $period, ['starts_on' => $start->toDateString()], $client->id);

            return $period;
        });
    }

    /** Copy agreement items into period targets, applying rollover only where the agreement allows it. */
    public function snapshotTargets(BillingPeriod $period, ?BillingPeriod $previous = null): void
    {
        $agreement = $period->agreement()->with('items')->first();
        $prevProgress = $previous ? collect($this->counter->progress($previous))->keyBy('id') : collect();
        // Match by what is being delivered (not by item id), so rollover survives agreement version changes.
        $key = fn ($t) => implode('|', [$t->service_type, $t->unit, $t->social_account_id, $t->content_format]);
        $prevByKey = $previous ? $previous->targets->keyBy($key) : collect();

        foreach ($agreement->items as $item) {
            $rollover = 0;
            if ($item->rollover_allowed && ($prevTarget = $prevByKey->get($key($item)))) {
                $row = $prevProgress->get($prevTarget->id);
                $rollover = $row && $row['remaining_to_min'] ? $row['remaining_to_min'] : 0;
            }
            $period->targets()->create([
                'agreement_item_id' => $item->id,
                'service_type' => $item->service_type,
                'label' => $item->label,
                'unit' => $item->unit,
                'min_quantity' => $item->min_quantity,
                'max_quantity' => $item->max_quantity,
                'social_account_id' => $item->social_account_id,
                'content_format' => $item->content_format,
                'rollover_quantity' => $rollover,
                'sort' => $item->sort,
            ]);
        }
    }

    /** Close ended periods and open the current one for every active client. Run daily. */
    public function renewAll(): int
    {
        $created = 0;
        foreach (Client::where('status', 'active')->get() as $client) {
            $client->periods()->where('status', 'open')->whereDate('ends_on', '<', now()->toDateString())
                ->update(['status' => 'closed']);
            $had = $client->periods()->count();
            $this->periodFor($client);
            $created += $client->periods()->count() - $had;
        }

        return $created;
    }
}
