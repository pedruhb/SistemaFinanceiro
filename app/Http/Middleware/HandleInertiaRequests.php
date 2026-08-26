<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $notifications = [];

        if ($user) {
            $notifications = $user->unreadNotifications()->take(5)->get()->map(function ($notif) {
                return [
                    'id' => $notif->id,
                    'data' => $notif->data,
                    'created_at' => $notif->created_at->diffForHumans(),
                ];
            });
        }

        $activeFamilyName = null;
        if (session('active_profile_type') === 'family' && session('active_family_id')) {
            $family = \App\Models\Family::find(session('active_family_id'));
            $activeFamilyName = $family ? $family->name : null;
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'activeProfileType' => session('active_profile_type', 'personal'),
            'activeFamilyId' => session('active_family_id'),
            'activeFamilyName' => $activeFamilyName,
            'unreadNotifications' => $notifications,
            'unreadNotificationsCount' => $user ? $user->unreadNotifications()->count() : 0,
        ];
    }
}
