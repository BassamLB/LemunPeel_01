<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\BillingPeriod;
use App\Models\Shoot;
use App\Services\DeliverableCounter;
use App\Services\PeriodManager;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Everything here is scoped to the signed-in client's own client_id and serialized
 * with client-safe presenters (no internal notes, no internal feedback).
 */
class OverviewController extends Controller
{
    private function period(Request $request, PeriodManager $periods): ?BillingPeriod
    {
        $client = $request->user()->client;
        if ($request->filled('period')) {
            return $client->periods()->findOrFail($request->integer('period'));
        }

        return $periods->periodFor($client);
    }

    private function summary(BillingPeriod $period, DeliverableCounter $counter): array
    {
        $shoots = $period->shoots()->with('creator')->where('status', '!=', 'cancelled')->orderBy('shoot_date')->get();
        $pubs = $period->publications()->with(['socialAccount', 'asset'])->orderBy('published_at')->get();

        return [
            'period' => ['id' => $period->id, 'label' => $period->label, 'status' => $period->status, 'starts_on' => $period->starts_on->toDateString(), 'ends_on' => $period->ends_on->toDateString()],
            'progress' => $counter->progress($period),
            'scheduledHours' => $counter->scheduledHours($period),
            'shootVisits' => $shoots->where('status', 'approved')->count(),
            'photos' => (int) $shoots->where('status', 'approved')->sum('photos_delivered'),
            'shoots' => $shoots->map(fn ($s) => Present::shoot($s))->values(),
            'publications' => $pubs->map(fn ($p) => Present::publication($p))->values(),
            'byAccount' => $pubs->where('status', 'published')->groupBy(fn ($p) => $p->socialAccount->display_name)
                ->map(fn ($g, $name) => ['account' => $name, 'posts' => $g->where('format', '!=', 'story')->count(), 'stories' => $g->where('format', 'story')->count()])->values(),
            'deliveredVideos' => $period->assets()->with('shoot')->where('kind', 'edited_video')->where('status', 'approved')->where('visibility', 'client')->get()->map(fn ($a) => Present::asset($a)),
        ];
    }

    public function index(Request $request, DeliverableCounter $counter, PeriodManager $periods)
    {
        $client = $request->user()->client;
        abort_unless($client, 403);
        $period = $this->period($request, $periods);

        return Inertia::render('portal/Overview', [
            'client' => $client->only('id', 'name'),
            'periods' => $client->periods()->get()->map(fn ($p) => ['id' => $p->id, 'label' => $p->label]),
            'summary' => $period ? $this->summary($period, $counter) : null,
            'pendingApprovals' => Asset::where('client_id', $client->id)->where('visibility', 'client')->where('status', 'awaiting_client')->count(),
            'upcoming' => Shoot::where('client_id', $client->id)->where('status', 'scheduled')->whereDate('shoot_date', '>=', today())->orderBy('shoot_date')->limit(5)->get()->map(fn ($s) => Present::shoot($s)),
        ]);
    }

    public function shoot(Request $request, Shoot $shoot)
    {
        abort_unless($shoot->client_id === $request->user()->client_id, 404);
        $shoot->load(['creator', 'assets' => fn ($q) => $q->where('visibility', 'client')->with('publications.socialAccount')]);

        return Inertia::render('portal/Shoot', [
            'shoot' => Present::shoot($shoot),
            'assets' => $shoot->assets->map(fn ($a) => [...Present::asset($a), 'publications' => $a->publications->where('status', 'published')->map(fn ($p) => Present::publication($p))->values()]),
        ]);
    }

    public function report(Request $request, BillingPeriod $period, DeliverableCounter $counter)
    {
        abort_unless($period->client_id === $request->user()->client_id, 404);
        $client = $request->user()->client;

        return Inertia::render('portal/Report', [
            'client' => $client->only('id', 'name'),
            ...$this->summary($period, $counter),
            'outstanding' => Asset::where('client_id', $client->id)->where('visibility', 'client')->where('status', 'awaiting_client')->get()->map(fn ($a) => Present::asset($a)),
            'requests' => $client->requests()->whereBetween('created_at', [$period->starts_on, $period->ends_on->copy()->endOfDay()])->get(['id', 'type', 'description', 'classification']),
        ]);
    }
}
