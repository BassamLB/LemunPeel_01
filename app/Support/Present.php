<?php

namespace App\Support;

use App\Models\Asset;
use App\Models\Publication;
use App\Models\Shoot;
use App\Models\Task;

/**
 * Explicit serializers. Client-facing variants never include internal notes,
 * internal feedback or employee performance details.
 */
class Present
{
    public static function shoot(Shoot $s, bool $internal = false): array
    {
        $data = [
            'id' => $s->id,
            'reference' => $s->reference,
            'client' => $s->relationLoaded('client') ? $s->client?->name : null,
            'client_id' => $s->client_id,
            'creator' => $s->creator?->name,
            'creator_id' => $s->creator_id,
            'shoot_date' => $s->shoot_date?->toDateString(),
            'location' => $s->location,
            'topic' => $s->topic,
            'objective' => $s->objective,
            'scheduled_start' => $s->scheduled_start?->toIso8601String(),
            'scheduled_end' => $s->scheduled_end?->toIso8601String(),
            'actual_start' => $s->actual_start?->toIso8601String(),
            'actual_end' => $s->actual_end?->toIso8601String(),
            'actual_hours' => $s->actual_minutes ? $s->actualHours() : null,
            'scheduled_hours' => $s->scheduledHours(),
            'status' => $s->status,
            'approved_at' => $s->approved_at?->toIso8601String(),
            'content_description' => $s->content_description,
            'photos_delivered' => $s->photos_delivered,
            'remaining_editing' => $s->remaining_editing,
            'media_link' => $s->media_link,
        ];
        if ($internal) {
            $data['internal_notes'] = $s->internal_notes;
        }

        return $data;
    }

    public static function asset(Asset $a, bool $internal = false): array
    {
        $data = [
            'id' => $a->id,
            'title' => $a->title,
            'kind' => $a->kind,
            'url' => $a->url,
            'preview_url' => $a->preview_url,
            'status' => $a->status,
            'is_revision' => $a->isRevision(),
            'parent_asset_id' => $a->parent_asset_id,
            'shoot_reference' => $a->shoot?->reference,
            'shoot_id' => $a->shoot_id,
            'client' => $a->relationLoaded('client') ? $a->client?->name : null,
            'client_id' => $a->client_id,
            'approved_at' => $a->approved_at?->toIso8601String(),
            'publications_count' => $a->publications_count ?? null,
            'updated_at' => $a->updated_at?->toIso8601String(),
        ];
        if ($internal) {
            $data['internal_notes'] = $a->internal_notes;
            $data['visibility'] = $a->visibility;
            $data['creator'] = $a->creator?->name;
        }

        return $data;
    }

    public static function publication(Publication $p): array
    {
        return [
            'id' => $p->id,
            'client' => $p->relationLoaded('client') ? $p->client?->name : null,
            'client_id' => $p->client_id,
            'account' => $p->socialAccount?->display_name,
            'social_account_id' => $p->social_account_id,
            'platform' => $p->socialAccount?->platform,
            'format' => $p->format,
            'caption' => $p->caption,
            'preview_url' => $p->preview_url,
            'work_performed' => $p->work_performed,
            'campaign' => $p->campaign,
            'scheduled_at' => $p->scheduled_at?->toIso8601String(),
            'published_at' => $p->published_at?->toIso8601String(),
            'status' => $p->status,
            'live_link' => $p->live_link,
            'asset_id' => $p->asset_id,
            'asset_title' => $p->asset?->title,
        ];
    }

    public static function task(Task $t): array
    {
        return [
            'id' => $t->id,
            'title' => $t->title,
            'description' => $t->description,
            'client' => $t->client?->name,
            'client_id' => $t->client_id,
            'service_type' => $t->service_type,
            'assignee' => $t->assignee?->name,
            'assigned_user_id' => $t->assigned_user_id,
            'priority' => $t->priority,
            'start_at' => $t->start_at?->toIso8601String(),
            'due_at' => $t->due_at?->toIso8601String(),
            'estimated_minutes' => $t->estimated_minutes,
            'status' => $t->status,
            'internal_notes' => $t->internal_notes,
            'reference_link' => $t->reference_link,
            'shoot_reference' => $t->shoot?->reference,
            'overdue' => $t->isOverdue(),
            'completed_at' => $t->completed_at?->toIso8601String(),
        ];
    }

    public static function options(): array
    {
        return [
            'serviceTypes' => \App\Models\AgreementItem::SERVICE_TYPES,
            'units' => \App\Models\AgreementItem::UNITS,
            'formats' => \App\Models\AgreementItem::FORMATS,
            'platforms' => \App\Models\SocialAccount::PLATFORMS,
            'taskStatuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
            'assetKinds' => Asset::KINDS,
            'assetStatuses' => Asset::STATUSES,
            'jobRoles' => \App\Models\User::JOB_ROLES,
            'requestTypes' => \App\Models\ClientRequest::TYPES,
            'classifications' => \App\Models\ClientRequest::CLASSIFICATIONS,
        ];
    }
}
