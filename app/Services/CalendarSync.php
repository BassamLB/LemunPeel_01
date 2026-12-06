<?php

namespace App\Services;

use App\Models\Shoot;
use App\Models\Task;
use Illuminate\Support\Facades\Log;

/**
 * One-way mirror from the platform to Google Calendar (platform is the source of truth).
 *
 * Phase 1 ships this as a seam: event IDs are stored on tasks/shoots so updates replace events
 * instead of duplicating them. The Google driver is enabled once OAuth credentials exist
 * (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET) and each employee connects a work calendar.
 */
class CalendarSync
{
    public function enabled(): bool
    {
        return (bool) config('services.google.client_id');
    }

    public function syncTask(Task $task): void
    {
        if (! $this->enabled() || ! $task->assigned_user_id) {
            return;
        }
        // Time-blocked tasks become events; deadline-only tasks become deadline reminders.
        $payload = [
            'summary' => $task->title.($task->client ? " · {$task->client->name}" : ''),
            'start' => $task->start_at ?? $task->due_at,
            'end' => $task->start_at && $task->estimated_minutes ? $task->start_at->copy()->addMinutes($task->estimated_minutes) : $task->due_at,
            'status' => $task->status,
            'link' => route('work.tasks.index'),
            'cancel' => $task->status === 'completed' && ! $task->due_at,
        ];
        Log::info('calendar.sync.task', ['task' => $task->id, 'event' => $task->google_event_id, 'payload' => $payload]);
    }

    public function syncShoot(Shoot $shoot): void
    {
        if (! $this->enabled()) {
            return;
        }
        Log::info('calendar.sync.shoot', ['shoot' => $shoot->id, 'event' => $shoot->google_event_id, 'cancel' => $shoot->status === 'cancelled']);
    }
}
