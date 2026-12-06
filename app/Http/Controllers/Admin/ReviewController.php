<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Shoot;
use App\Services\PeriodManager;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReviewController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/Reviews', [
            'shoots' => Shoot::with(['client', 'creator'])->where('status', 'logged')->orderBy('shoot_date')->get()->map(fn ($s) => Present::shoot($s, true)),
            'assets' => Asset::with(['client', 'shoot', 'creator', 'feedback.user'])->whereIn('status', ['internal_review', 'changes_requested', 'awaiting_client'])
                ->orderBy('updated_at')->get()->map(fn ($a) => [...Present::asset($a, true), 'feedback' => $a->feedback->map(fn ($f) => ['by' => $f->user?->name, 'action' => $f->action, 'body' => $f->body, 'internal' => $f->is_internal, 'at' => $f->created_at->toIso8601String()])]),
        ]);
    }

    /** Approving a logged shoot is what deducts its actual hours from the allowance. */
    public function approveShoot(Shoot $shoot, PeriodManager $periods)
    {
        abort_unless($shoot->status === 'logged' && $shoot->actual_minutes, 422, 'Shoot must be logged with an actual duration first.');
        $period = $periods->periodFor($shoot->client, $shoot->shoot_date);
        $shoot->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now(), 'billing_period_id' => $period?->id]);
        ActivityLog::record('shoot.approved', $shoot, ['hours' => $shoot->actualHours()]);

        return back();
    }

    public function reviewAsset(Request $request, Asset $asset, PeriodManager $periods, \App\Services\Workflow $workflow)
    {
        $data = $request->validate([
            'decision' => 'required|in:send_to_client,approve,request_revision',
            'body' => 'nullable|string|max:3000',
        ]);

        match ($data['decision']) {
            'send_to_client' => $asset->update(['status' => 'awaiting_client', 'visibility' => 'client']),
            'approve' => $asset->update(['status' => 'approved', 'approved_at' => now(), 'billing_period_id' => $periods->periodFor($asset->client)?->id]),
            'request_revision' => $asset->update(['status' => 'draft']),
        };
        $workflow->assetStageChanged($asset);
        $asset->feedback()->create(['user_id' => auth()->id(), 'action' => $data['decision'], 'body' => $data['body'] ?? null, 'is_internal' => true]);
        ActivityLog::record('asset.'.$data['decision'], $asset);

        return back();
    }
}
