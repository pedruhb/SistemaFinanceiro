<?php

namespace App\Http\Controllers;

use App\Models\Family;
use App\Models\FamilyInvite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class FamilyController extends Controller
{
    public function settings(Request $request)
    {
        $user = $request->user();
        $familyId = session('active_family_id');

        if (!$familyId || session('active_profile_type') !== 'family') {
            return redirect()->route('profiles.index')->with('error', 'Selecione uma família para acessar as configurações.');
        }

        $family = Family::with('members')->findOrFail($familyId);

        $invites = [];
        if ($family->created_by === $user->id) {
            $invites = $family->invites()->where('used', false)->where(function($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->get();
        }

        return Inertia::render('Family/Settings', [
            'family' => $family,
            'invites' => $invites,
        ]);
    }

    public function update(Request $request, Family $family)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $family->update([
            'name' => $request->name,
        ]);

        return back()->with('message', 'Família atualizada com sucesso!');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $user = $request->user();

        $family = Family::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name . '-' . Str::random(6)),
            'created_by' => $user->id,
        ]);

        $user->families()->attach($family->id);

        session([
            'active_profile_type' => 'family',
            'active_family_id' => $family->id,
        ]);

        return redirect()->route('dashboard');
    }

    public function join(Request $request)
    {
        $request->validate([
            'invite_token' => 'required|string',
        ]);

        $invite = FamilyInvite::where('token', $request->invite_token)
            ->where('used', false)
            ->where(function($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })->first();

        if (!$invite) {
            return back()->withErrors(['invite_token' => 'Convite inválido ou expirado.']);
        }

        $user = $request->user();

        if ($user->families()->where('family_id', $invite->family_id)->exists()) {
            return back()->withErrors(['invite_token' => 'Você já pertence a esta família.']);
        }

        $user->families()->attach($invite->family_id);
        $invite->update(['used' => true]);

        session([
            'active_profile_type' => 'family',
            'active_family_id' => $invite->family_id,
        ]);

        return redirect()->route('dashboard');
    }

    public function generateInvite(Request $request)
    {
        $user = $request->user();
        $familyId = session('active_family_id');
        
        if (!$familyId || session('active_profile_type') !== 'family') {
            return back()->withErrors(['error' => 'Selecione uma família.']);
        }

        $family = Family::find($familyId);
        if ($family->created_by !== $user->id) {
            return back()->withErrors(['error' => 'Apenas o administrador pode gerar convites.']);
        }

        FamilyInvite::create([
            'family_id' => $familyId,
            'token' => Str::random(10),
            'expires_at' => now()->addHours(3),
        ]);

        return back()->with('message', 'Convite gerado com sucesso!');
    }

    public function removeMember(Request $request, User $userToRemove)
    {
        $user = $request->user();
        $familyId = session('active_family_id');
        
        if (!$familyId || session('active_profile_type') !== 'family') {
            return back()->withErrors(['error' => 'Selecione uma família.']);
        }

        // Check if user to remove is in this family
        if (!$userToRemove->families()->where('family_id', $familyId)->exists()) {
            return back()->withErrors(['error' => 'Usuário não pertence a esta família.']);
        }

        $family = Family::find($familyId);

        // Only the creator or the person themselves can remove
        if ($family->created_by !== $user->id && $user->id !== $userToRemove->id) {
            return back()->withErrors(['error' => 'Você não tem permissão para remover este membro.']);
        }

        if ($family->created_by === $userToRemove->id) {
            return back()->withErrors(['error' => 'O administrador não pode ser removido da família.']);
        }

        $userToRemove->families()->detach($familyId);

        if ($user->id === $userToRemove->id) {
            return redirect()->route('profiles.index');
        }

        return back();
    }
}
