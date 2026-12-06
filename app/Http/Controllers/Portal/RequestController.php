<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RequestController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('portal/Requests', [
            'requests' => ClientRequest::where('client_id', $request->user()->client_id)->latest()->get()
                ->map(fn ($r) => [...$r->only('id', 'type', 'description', 'classification'), 'desired_date' => $r->desired_date?->toDateString(), 'created_at' => $r->created_at->toIso8601String()]),
            'types' => ClientRequest::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(ClientRequest::TYPES)],
            'description' => 'required|string|max:3000',
            'desired_date' => 'nullable|date|after_or_equal:today',
        ]);
        $r = ClientRequest::create([...$data, 'client_id' => $request->user()->client_id, 'submitted_by' => $request->user()->id]);
        ActivityLog::record('request.submitted', $r);

        return back()->with('success', 'Request sent. We will confirm scope and timing shortly.');
    }
}
