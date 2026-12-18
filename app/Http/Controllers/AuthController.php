<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Mail\LoginTokenMail;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request, AuditLogger $audit)
    {
        $cred = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        if (! Auth::attempt($cred + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau kata sandi tidak cocok, atau akun dinonaktifkan.']);
        }
        $request->session()->regenerate();
        $audit->log('Masuk', 'Sesi');

        return redirect()->intended(route(Auth::user()->role->home()));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request, AuditLogger $audit)
    {
        $emailRule = app()->environment('testing') ? 'email:rfc' : 'email:rfc,dns';
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', $emailRule, 'max:160', 'unique:users,email'],
            'nim' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.email' => 'Gunakan alamat email aktif dengan domain yang valid.',
        ]);
        $user = User::create($data + ['role' => Role::Peminjam->value, 'trust_score' => 70, 'is_active' => true]);
        Auth::login($user);
        $request->session()->regenerate();
        $audit->log('Mendaftar akun', $user->email, null, $user->id);

        return redirect()->route('home')->with('ok', 'Akun dibuat. Selamat datang di SILABAR!');
    }

    public function showTokenForm()
    {
        return view('auth.token');
    }

    public function sendLoginToken(Request $request)
    {
        $d = $request->validate(['email' => ['required', 'email']]);
        $email = mb_strtolower(trim($d['email']));
        $user = User::where('email', $email)->where('is_active', true)->first();

        if ($user) {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            DB::table('email_login_tokens')->where('email', $email)->whereNull('used_at')->delete();
            DB::table('email_login_tokens')->insert([
                'email' => $email,
                'token_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            Mail::to($user->email)->send(new LoginTokenMail($user->name, $code, 10));
        }

        return redirect()->route('login.token')
            ->with('token_email', $email)
            ->with('ok', 'Jika email terdaftar dan aktif, kode token 6 digit telah dikirim ke email Anda.');
    }

    public function verifyLoginToken(Request $request, AuditLogger $audit)
    {
        $d = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'digits:6'],
        ], [
            'token.digits' => 'Kode token harus terdiri dari 6 digit angka.',
        ]);

        $email = mb_strtolower(trim($d['email']));
        $record = DB::table('email_login_tokens')
            ->where('email', $email)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $record || ! Hash::check($d['token'], $record->token_hash)) {
            return back()->withInput($request->only('email'))
                ->with('token_email', $email)
                ->withErrors(['token' => 'Kode token salah atau sudah kedaluwarsa.']);
        }

        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Akun tidak ditemukan atau dinonaktifkan.']);
        }

        DB::table('email_login_tokens')->where('id', $record->id)->update(['used_at' => now()]);
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $audit->log('Masuk via token email', 'Sesi');

        return redirect()->intended(route($user->role->home()));
    }

    public function redirectGoogle(Request $request)
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        if (! $clientId || ! $clientSecret) {
            return redirect()->route('login')->withErrors(['email' => 'Login Google belum dikonfigurasi pada server (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET).']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $redirectUri = url(config('services.google.redirect', '/auth/google/callback'));

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callbackGoogle(Request $request, AuditLogger $audit)
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $actualState = (string) $request->query('state', '');
        if ($expectedState === '' || ! hash_equals($expectedState, $actualState) || $request->has('error')) {
            return redirect()->route('login')->withErrors(['email' => 'Autentikasi Google dibatalkan atau sesi tidak valid.']);
        }

        $code = (string) $request->query('code', '');
        $redirectUri = url(config('services.google.redirect', '/auth/google/callback'));
        $tokenResp = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResp->ok() || ! $tokenResp->json('access_token')) {
            return redirect()->route('login')->withErrors(['email' => 'Gagal memverifikasi akun Google.']);
        }

        $profile = Http::withToken($tokenResp->json('access_token'))->timeout(15)->get('https://www.googleapis.com/oauth2/v3/userinfo');
        $email = mb_strtolower(trim((string) $profile->json('email', '')));
        $verified = (bool) $profile->json('email_verified', false);
        if (! $profile->ok() || $email === '' || ! $verified) {
            return redirect()->route('login')->withErrors(['email' => 'Email Google tidak terverifikasi.']);
        }

        $user = User::where('email', $email)->first();
        if ($user && ! $user->is_active) {
            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan oleh Admin.']);
        }

        if (! $user) {
            $user = User::create([
                'name' => Str::limit((string) ($profile->json('name') ?: explode('@', $email)[0]), 120, ''),
                'email' => $email,
                'password' => Str::password(24),
                'role' => Role::Peminjam->value,
                'trust_score' => 70,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $audit->log('Mendaftar via Google', $user->email, null, $user->id);
        } else {
            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            $audit->log('Masuk via Google', 'Sesi', null, $user->id);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route($user->role->home()));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
