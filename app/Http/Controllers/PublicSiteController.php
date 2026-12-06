<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicSiteController extends Controller
{
    public function home()
    {
        return Inertia::render('Welcome');
    }

    public function inquire(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'company' => 'nullable|string|max:160',
            'phone' => 'nullable|string|max:40',
            'services' => 'nullable|array',
            'services.*' => 'string|max:60',
            'message' => 'required|string|max:3000',
            'website' => 'prohibited', // honeypot
        ]);

        $inquiry = Inquiry::create($data);
        ActivityLog::record('lead.received', $inquiry);

        return back()->with('success', 'Thanks! We will get back to you shortly.');
    }
}
