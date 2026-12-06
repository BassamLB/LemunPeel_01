<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    ...$user->only('id', 'name', 'email', 'role', 'job_roles', 'client_id', 'email_verified_at', 'created_at', 'updated_at'),
                    'client_name' => $user->client?->name,
                ] : null,
            ],
            'counts' => fn () => $user?->isFounder() ? [
                'reviews' => \App\Models\Shoot::where('status', 'logged')->count() + \App\Models\Asset::where('status', 'internal_review')->count(),
                'requests' => \App\Models\ClientRequest::where('classification', 'new')->count(),
                'leads' => \App\Models\Inquiry::where('status', 'new')->count(),
            ] : ($user?->isClient() ? [
                'approvals' => \App\Models\Asset::where('client_id', $user->client_id)->where('visibility', 'client')->where('status', 'awaiting_client')->count(),
            ] : []),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ]);
    }
}
