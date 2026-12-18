<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request, AuditLogger $audit)
    {
        $user = $request->user();
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nim' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
        ]);

        $user->fill([
            'name' => $d['name'],
            'nim' => $d['nim'] ?? null,
            'organization' => $d['organization'] ?? null,
            'phone' => $d['phone'] ?? null,
        ]);

        if (! empty($d['password'])) {
            if (empty($d['current_password']) || ! Hash::check($d['current_password'], $user->password)) {
                return back()->withInput($request->except(['current_password', 'password', 'password_confirmation']))
                    ->withErrors(['current_password' => 'Kata sandi saat ini tidak cocok.']);
            }
            $user->password = $d['password'];
        }

        $user->save();
        $audit->log('Memperbarui profil', $user->name);

        return back()->with('ok', 'Profil berhasil diperbarui.');
    }
}
