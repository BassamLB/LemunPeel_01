<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class InquiryController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/Leads', [
            'leads' => Inquiry::latest()->get(),
            'statuses' => Inquiry::STATUSES,
        ]);
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $inquiry->update($request->validate([
            'status' => ['required', Rule::in(Inquiry::STATUSES)],
            'internal_notes' => 'nullable|string|max:5000',
        ]));

        return back();
    }
}
