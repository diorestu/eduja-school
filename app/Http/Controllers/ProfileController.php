<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Show the user profile form.
     */
    public function show()
    {
        return view('pages.profile', [
            'title' => 'Profil Pengguna',
            'alumniProfile' => auth()->user()?->hasRole('alumni')
                ? \App\Models\Alumni::where('school_id', session('active_school_id'))->where('user_id', auth()->id())->first()
                : null,
            'user' => auth()->user()
        ]);
    }

    /**
     * Update the user profile.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'fname' => 'required|string|max:120',
            'lname' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $newEmail = strtolower(trim($validated['email']));
        $emailChanged = $newEmail !== strtolower($user->email);

        $user->name = trim($validated['fname'].' '.($validated['lname'] ?? ''));
        $user->email = $newEmail;

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($request->has('phone')) {
            $digits = preg_replace('/\D+/', '', (string) $validated['phone']);
            $user->phone = filled($validated['phone']) ? trim($validated['phone']) : null;
            $user->phone_normalized = $digits !== ''
                ? (str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits)
                : null;
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', 'Profil Anda berhasil diperbarui!');
    }
}
