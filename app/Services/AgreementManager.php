<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Agreement;
use App\Models\Client;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AgreementManager
{
    /**
     * Agreements are never edited in place: every change creates a new version.
     * The open period re-snapshots only if the new version takes effect on or before its start;
     * otherwise it applies from the next period. Closed periods are never touched.
     */
    public function saveVersion(Client $client, array $items, string $effectiveFrom, ?string $notes = null): Agreement
    {
        return DB::transaction(function () use ($client, $items, $effectiveFrom, $notes) {
            $current = $client->activeAgreement;
            $from = Carbon::parse($effectiveFrom);

            if ($current) {
                $current->update(['is_active' => false, 'effective_to' => $from->copy()->subDay()]);
            }

            $agreement = Agreement::create([
                'client_id' => $client->id,
                'version' => ($client->agreements()->max('version') ?? 0) + 1,
                'effective_from' => $from,
                'is_active' => true,
                'notes' => $notes,
                'created_by' => auth()->id(),
            ]);

            foreach (array_values($items) as $i => $item) {
                $agreement->items()->create([...$item, 'sort' => $i]);
            }

            $open = $client->periods()->where('status', 'open')->whereDate('starts_on', '>=', $from)->get();
            foreach ($open as $period) {
                $period->update(['agreement_id' => $agreement->id]);
                $period->targets()->delete();
                $previous = $client->periods()->whereDate('ends_on', '<', $period->starts_on)->with('targets')->first();
                app(PeriodManager::class)->snapshotTargets($period, $previous);
            }

            ActivityLog::record('agreement.versioned', $agreement, ['version' => $agreement->version, 'items' => count($items)], $client->id);

            return $agreement;
        });
    }
}
