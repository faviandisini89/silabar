@extends('layouts.app')
@section('title', 'Profil saya')
@section('subtitle', 'Kelola informasi akun dan kata sandi Anda')
@section('content')
<div class="g">
    <section class="panel c7">
        <div class="ph"><div><h3>Informasi Profil</h3><small>Perubahan nama akan langsung tampil di tiket dan riwayat</small></div></div>
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="name">Nama Lengkap</label>
                <input class="in" id="name" name="name" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="two">
                <div class="field">
                    <label for="email">Alamat Email</label>
                    <input class="in" id="email" value="{{ $user->email }}" disabled style="opacity:0.7;">
                </div>
                <div class="field">
                    <label for="phone">Nomor Telepon / WhatsApp</label>
                    <input class="in" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx">
                </div>
            </div>
            <div class="two">
                <div class="field">
                    <label for="nim">NIM / NIP</label>
                    <input class="in" id="nim" name="nim" value="{{ old('nim', $user->nim) }}" placeholder="Opsional">
                </div>
                <div class="field">
                    <label for="organization">Organisasi / Prodi / Unit</label>
                    <input class="in" id="organization" name="organization" value="{{ old('organization', $user->organization) }}" placeholder="Opsional">
                </div>
            </div>

            <hr class="dash">
            <h4 style="margin-bottom:10px;">Ganti Kata Sandi (Opsional)</h4>
            <div class="field">
                <label for="current_password">Kata Sandi Saat Ini</label>
                <input class="in" id="current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Isi hanya jika ingin mengubah sandi">
            </div>
            <div class="two">
                <div class="field">
                    <label for="password">Kata Sandi Baru</label>
                    <input class="in" id="password" name="password" type="password" autocomplete="new-password" placeholder="Min. 8 karakter">
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
                    <input class="in" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Ulangi sandi baru">
                </div>
            </div>

            <div class="row" style="justify-content:flex-end; margin-top:8px;">
                <button type="submit" class="btn pri">Simpan Profil</button>
            </div>
        </form>
    </section>

    <section class="panel c5 flat">
        <div class="ph"><h3>Ringkasan Akun</h3></div>
        <dl class="kv">
            <dt>Peran</dt><dd><span class="tag pri">{{ $user->role->label() }}</span></dd>
            <dt>Status Akun</dt><dd><span class="tag {{ $user->is_active ? 'moss' : 'brick' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></dd>
            @if ($user->role->value === 'peminjam')
                <dt>Trust Score</dt><dd>{{ $user->trust_score }} / 100</dd>
            @endif
            <dt>Email Terverifikasi</dt><dd>{{ $user->email_verified_at ? $user->email_verified_at->translatedFormat('j M Y') : 'Belum' }}</dd>
        </dl>
    </section>
</div>
@endsection
