@extends('layouts.guest')
@section('title', 'Masuk dengan Token Email')
@section('content')
<div class="auth-page">
    <div class="auth-container">
        <div class="auth-top">
            <a href="{{ route('login') }}" class="back-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kembali ke Masuk
            </a>
            <button class="ibtn" type="button" data-theme-toggle aria-label="Ganti tema">{!! \App\Support\Icon::svg('moon') !!}</button>
        </div>

        <div class="auth-card-clean">
            <div class="auth-header">
                <h2>Token Login Email</h2>
                <p>Kami akan mengirimkan kode OTP 6 digit ke alamat email terdaftar Anda.</p>
            </div>

            @include('partials.flash')

            <form method="POST" action="{{ route('login.token.send') }}" class="auth-form" style="margin-bottom:20px;">
                @csrf
                <div class="field">
                    <label for="token_send_email">Alamat Email Terdaftar</label>
                    <input class="in" id="token_send_email" name="email" type="email" value="{{ old('email', session('token_email')) }}" placeholder="nama@kampus.ac.id" required>
                </div>
                <button type="submit" class="btn btn-block" style="padding:10px 16px;">Kirim Kode Token ke Email</button>
            </form>

            <hr class="dash">

            <form method="POST" action="{{ route('login.token.verify') }}" class="auth-form" style="margin-top:16px;">
                @csrf
                <div class="field">
                    <label for="verify_email">Email</label>
                    <input class="in" id="verify_email" name="email" type="email" value="{{ old('email', session('token_email')) }}" placeholder="nama@kampus.ac.id" required>
                </div>
                <div class="field">
                    <label for="token">Kode Token (6 Digit)</label>
                    <input class="in" id="token" name="token" type="text" inputmode="numeric" maxlength="6" placeholder="123456" required>
                </div>
                <button type="submit" class="btn pri btn-block" style="padding:12px 20px; font-size:15px;">Verifikasi &amp; Masuk</button>
            </form>
        </div>
    </div>
</div>
@endsection
