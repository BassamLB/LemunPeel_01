<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Services\PeriodManager;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ApprovalController extends Controller
{
    public function index(Request $request)
    {
        $clientId = $request->user()->client_id;
        $assets = Asset::with(['shoot', 'feedback' => fn ($q) => $q->where('is_internal', false)->with('user:id,name')])
            ->where('client_id', $clientId)->where('visibility', 'client')->latest('updated_at')->limit(100)->get();

        return Inertia::render('portal/Approvals', [
            'pending' => $assets->where('status', 'awaiting_client')->map(fn ($a) => $this->present($a))->values(),
            'history' => $assets->whereIn('status', ['approved', 'changes_requested'])->map(fn ($a) => $this->present($a))->values(),
        ]);
    }

    private function present(Asset $a): array
    {
        return [...Present::asset($a), 'feedback' => $a->feedback->map(fn ($f) => ['by' => $f->user?->name, 'action' => $f->action, 'body' => $f->body, 'at' => $f->created_at->toIso8601String()])];
    }

    public function decide(Request $request, Asset $asset, PeriodManager $periods, \App\Services\Workflow $workflow)
    {
        $user = $request->user();
        abort_unless($asset->client_id === $user->client_id && $asset->visibility === 'client', 404);
        abort_unless($asset->status === 'awaiting_client', 422, 'This item is not awaiting your approval.');
        $data = $request->validate([
            'decision' => 'required|in:approved,changes_requested',
            'body' => 'required_if:decision,changes_requested|nullable|string|max:3000',
        ]);

        if ($data['decision'] === 'approved') {
            $asset->update(['status' => 'approved', 'approved_at' => now(), 'billing_period_id' => $periods->periodFor($asset->client)?->id]);
        } else {
            $asset->update(['status' => 'changes_requested']);
        }
        $workflow->assetStageChanged($asset);
        $asset->feedback()->create(['user_id' => $user->id, 'action' => $data['decision'], 'body' => $data['body'] ?? null, 'is_internal' => false]);
        ActivityLog::record('client.'.$data['decision'], $asset);

        return back();
    }
}
