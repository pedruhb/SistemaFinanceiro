<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class ProfileSelectionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $families = $user->families;

        return Inertia::render('Profiles/Index', [
            'families' => $families,
        ]);
    }

    public function select(Request $request)
    {
        $request->validate([
            'type' => 'required|in:personal,family',
            'family_id' => 'nullable|required_if:type,family|exists:families,id',
        ]);

        $user = $request->user();

        if ($request->type === 'family') {
            // Verify if user belongs to this family
            if (!$user->families()->where('family_id', $request->family_id)->exists()) {
                abort(403, 'Você não pertence a esta família.');
            }

            session([
                'active_profile_type' => 'family',
                'active_family_id' => $request->family_id,
            ]);
        } else {
            session([
                'active_profile_type' => 'personal',
                'active_family_id' => null,
            ]);
        }

        return redirect()->route('dashboard');
    }
}
