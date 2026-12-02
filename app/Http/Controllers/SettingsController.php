<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        return view('settings.index', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = [
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ];

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store("avatars/{$user->id}", 'public');
        }

        $user->update($data);

        return back()->with('success', 'Profil pengguna berhasil diperbarui.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make((string) $request->input('password')),
        ]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function updatePreferences(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'theme_preference' => ['required', 'in:system,light,dark'],
        ]);

        $request->user()->update($validated);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'theme_preference' => $validated['theme_preference']]);
        }

        return back()->with('success', 'Preferensi tampilan berhasil disimpan.');
    }
}
