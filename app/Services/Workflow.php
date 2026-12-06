<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Task;

/** Moves linked tasks along when an asset changes stage, and hands off to the next role. */
class Workflow
{
    public function assetStageChanged(Asset $asset): void
    {
        $taskStatus = match ($asset->status) {
            'internal_review' => 'internal_review',
            'awaiting_client' => 'awaiting_client',
            'changes_requested', 'draft' => 'revisions',
            'approved' => 'completed',
            default => null,
        };
        if (! $taskStatus) {
            return;
        }
        Task::where('asset_id', $asset->id)->where('status', '!=', 'completed')->get()->each(function (Task $t) use ($taskStatus, $asset) {
            // A brand-new draft (no review yet) keeps its own status.
            if ($asset->status === 'draft' && $t->status === 'todo') {
                return;
            }
            $t->update(['status' => $taskStatus, 'completed_at' => $taskStatus === 'completed' ? now() : null]);
        });

        if ($asset->status === 'approved' && in_array($asset->kind, ['edited_video', 'design', 'photo_set'])) {
            $this->handoffToSocial($asset);
        }
    }

    /** After an edit is approved, the social media manager gets a caption + publishing task linked to the same asset. */
    private function handoffToSocial(Asset $asset): void
    {
        if (Task::where('asset_id', $asset->id)->where('service_type', 'social_media_management')->exists()) {
            return;
        }
        $smm = $asset->client->team()->get()->first(fn ($u) => $u->hasJobRole('social_media_manager'));
        Task::create([
            'title' => "Caption & publish: {$asset->title}",
            'client_id' => $asset->client_id,
            'service_type' => 'social_media_management',
            'assigned_user_id' => $smm?->id,
            'created_by' => auth()->id(),
            'asset_id' => $asset->id,
            'shoot_id' => $asset->shoot_id,
            'reference_link' => $asset->url,
            'due_at' => now()->addDays(2)->setTime(18, 0),
        ]);
    }
}
