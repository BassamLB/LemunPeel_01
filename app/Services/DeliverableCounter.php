<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\BillingPeriod;
use App\Models\PeriodTarget;
use App\Models\Publication;
use App\Models\Shoot;

/**
 * Single source of truth for "agreed vs delivered" numbers.
 *
 * Counting rules (from the brief):
 * - hours: actual duration of APPROVED shoots only; scheduled time is reported separately.
 * - videos: unique, approved, original edited videos (revisions and cross-posts never add to the count).
 * - photos: delivered photo count from approved shoots, no numerical limit applied.
 * - posts / stories: each actual publication counts once under its own account.
 */
class DeliverableCounter
{
    public function used(PeriodTarget $target, BillingPeriod $period): float
    {
        return match ($target->unit) {
            'hours' => round(Shoot::where('billing_period_id', $period->id)->where('status', 'approved')->sum('actual_minutes') / 60, 2),
            'videos' => (float) Asset::where('billing_period_id', $period->id)
                ->where('kind', 'edited_video')->where('status', 'approved')->whereNull('parent_asset_id')->count(),
            'photos' => (float) Shoot::where('billing_period_id', $period->id)->where('status', 'approved')->sum('photos_delivered'),
            'posts', 'stories' => (float) $this->publicationQuery($target, $period)->count(),
            default => 0.0,
        };
    }

    public function scheduledHours(BillingPeriod $period): float
    {
        $minutes = Shoot::where('billing_period_id', $period->id)->where('status', 'scheduled')->get()
            ->sum(fn (Shoot $s) => $s->scheduled_start && $s->scheduled_end ? $s->scheduled_start->diffInMinutes($s->scheduled_end) : 0);

        return round($minutes / 60, 2);
    }

    private function publicationQuery(PeriodTarget $target, BillingPeriod $period)
    {
        $q = Publication::where('billing_period_id', $period->id)->where('status', 'published');
        if ($target->social_account_id) {
            $q->where('social_account_id', $target->social_account_id);
        }
        if ($target->content_format) {
            $q->where('format', $target->content_format);
        } elseif ($target->unit === 'stories') {
            $q->where('format', 'story');
        } else {
            $q->where('format', '!=', 'story');
        }

        return $q;
    }

    /** Progress rows for every target in a period, safe to show to clients. */
    public function progress(BillingPeriod $period): array
    {
        $period->loadMissing('targets.socialAccount');
        $elapsed = $this->elapsedFraction($period);

        return $period->targets->map(function (PeriodTarget $t) use ($period, $elapsed) {
            $used = $this->used($t, $period);
            $min = $t->effectiveMin();
            $max = $t->effectiveMax();
            $unlimited = $t->isUnlimited();
            $pct = $unlimited || ! $min ? null : min(100, round($used / $min * 100));
            $atRisk = ! $unlimited && $min && $elapsed > 0.5 && ($used / $min) < ($elapsed - 0.25);

            return [
                'id' => $t->id,
                'label' => $t->label,
                'service_type' => $t->service_type,
                'unit' => $t->unit,
                'account' => $t->socialAccount?->display_name,
                'platform' => $t->socialAccount?->platform,
                'used' => $used,
                'min' => $min,
                'max' => $max,
                'unlimited' => $unlimited,
                'remaining' => $unlimited || $max === null ? null : max(0, round($max - $used, 2)),
                'remaining_to_min' => $unlimited || $min === null ? null : max(0, round($min - $used, 2)),
                'rollover' => $t->rollover_quantity,
                'adjustment' => $t->adjustment,
                'adjustment_note' => $t->adjustment_note,
                'percent' => $pct,
                'at_risk' => $atRisk,
                'nearly_used' => $t->unit === 'hours' && $max && $used / $max >= 0.85,
            ];
        })->values()->all();
    }

    public function elapsedFraction(BillingPeriod $period): float
    {
        $total = $period->starts_on->diffInDays($period->ends_on) + 1;
        $done = $period->starts_on->diffInDays(now()->startOfDay(), false) + 1;

        return max(0, min(1, $done / max(1, $total)));
    }

    public function health(BillingPeriod $period): string
    {
        $rows = $this->progress($period);

        return collect($rows)->contains('at_risk', true) ? 'attention' : 'on_track';
    }
}
