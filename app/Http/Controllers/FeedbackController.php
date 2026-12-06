<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Shoot;
use App\Models\Task;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    private const TYPES = ['asset' => Asset::class, 'shoot' => Shoot::class, 'task' => Task::class];

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject_type' => 'required|in:'.implode(',', array_keys(self::TYPES)),
            'subject_id' => 'required|integer',
            'body' => 'required|string|max:3000',
        ]);
        $user = $request->user();
        $subject = (self::TYPES[$data['subject_type']])::findOrFail($data['subject_id']);

        // Clients may only comment on their own client-visible assets; tasks are staff-only.
        if ($user->isClient()) {
            abort_unless($subject instanceof Asset && $subject->visibility === 'client' && $subject->client_id === $user->client_id, 403);
        } else {
            abort_unless(! $subject->client_id || $user->canAccessClient($subject->client_id), 403);
        }

        $subject->feedback()->create([
            'user_id' => $user->id,
            'action' => 'comment',
            'body' => $data['body'],
            'is_internal' => ! $user->isClient() && ! $request->boolean('client_visible'),
        ]);

        return back();
    }
}
