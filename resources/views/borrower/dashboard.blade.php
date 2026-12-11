@extends('layouts.app')
@section('title', 'Beranda')
@section('subtitle', 'Ringkasan pinjamanmu')
@php
    use App\Support\{Charts, Fmt};
    use App\Services\StatsService;
    $h = now()->hour;
    $greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
    $unitWord = ['harian' => 'hari', 'mingguan' => 'pekan', 'bulanan' => 'bulan', 'tahunan' => 'tahun'][$period];
@endphp
@section('content')
<div class="g">
    <section class="hero c7" style="flex-direction:row;gap:18px;align-items:center;flex-wrap:wrap;display:flex">
        <div style="flex:1;min-width:240px;position:relative;z-index:1">
            <h2>{{ $greet }}, {{ $user->firstName() }}.</h2>
            <p style="margin:8px 0 14px;max-width:46ch">
                @if ($next)
                    Pinjaman <b>{{ $next->details->first()->item->name }}</b>@if ($next->details->count() > 1) dan {{ $next->details->count() - 1 }} barang lain{!! '' !!}@endif:
                    <b>{{ Fmt::until($next->due_at) }}</b>.
                @elseif ($active->count())
                    Kamu punya {{ $active->count() }} tiket yang sedang berjalan.
                @else
                    Belum ada tiket aktif. Cari barang yang kamu butuhkan di katalog.
                @endif
            </p>
            <div class="row wrap">
                <a class="btn sun" href="{{ route('catalog') }}">{!! \App\Support\Icon::svg('plus', 16) !!}Ajukan peminjaman</a>
                <a class="btn" href="{{ route('loans.index') }}">Lihat tiket</a>
                <button type="button" class="btn" id="openOnboarding" style="background:rgba(255,255,255,0.14);color:#fff;border-color:rgba(255,255,255,0.24)">{!! \App\Support\Icon::svg('info', 16) !!}Panduan pinjam</button>
            </div>
        </div>
        <div class="row" style="gap:12px;position:relative;z-index:1">
            {!! Charts::gauge($user->trust_score, 96) !!}
            <div style="max-width:150px"><div class="b">Trust score</div><div class="xs muted">Naik kalau kamu mengembalikan tepat waktu. @if (app(\App\Services\SettingsService::class)->bool('loan.auto_approve')) Di atas {{ app(\App\Services\SettingsService::class)->int('loan.auto_approve_trust') }}, barang berisiko rendah disetujui otomatis.@endif</div></div>
        </div>
    </section>
    <section class="c5" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="panel kpi"><span class="l">Total peminjaman</span><span class="v" data-count="{{ $kpi['total'] }}">0</span></div>
        <div class="panel kpi"><span class="l">Tepat waktu</span><span class="v" data-count="{{ round($kpi['on_time'] * 100) }}" data-fmt="pct">0</span></div>
        <div class="panel kpi warn"><span class="l">Tiket aktif</span><span class="v" data-count="{{ $active->count() }}">0</span></div>
        <div class="panel kpi {{ $kpi['unpaid'] > 0 ? 'bad' : '' }}"><span class="l">Denda berjalan</span><span class="v" style="font-size:{{ $kpi['unpaid'] > 0 ? 24 : 34 }}px">{{ $kpi['unpaid'] > 0 ? Fmt::rp($kpi['unpaid']) : 'Nol' }}</span></div>
    </section>

    <section class="panel c7">
        <div class="ph"><div><h3>Tiket aktif</h3>@if ($active->count())<small>Tunjukkan QR ke petugas saat mengambil dan mengembalikan</small>@endif</div><span class="sp"></span>@if ($active->count() > 3)<a class="btn sm" href="{{ route('loans.index') }}">Semua</a>@endif</div>
        <div class="stack grow">
            @forelse ($active->take(3) as $l)<x-ticket :loan="$l" />
            @empty
                <div class="empty">{!! \App\Support\Icon::svg('ticket', 32) !!}<b>Belum ada tiket</b>Pilih barang di katalog, tentukan jadwal, lalu ajukan.<a class="btn pri" href="{{ route('catalog') }}">Buka katalog</a></div>
            @endforelse
        </div>
    </section>

    <section class="panel c5">
        <div class="ph"><div><h3>Statistik peminjamanmu</h3><small>Jumlah peminjaman per periode</small></div><span class="sp"></span>
            <div class="seg">@foreach (StatsService::PERIODS as $k => $label)<a class="{{ $period === $k ? 'on' : '' }}" href="{{ route('home', ['p' => $k]) }}" style="padding:5px 11px;border-radius:7px;font-size:13px;font-weight:600;text-decoration:none;color:{{ $period === $k ? 'var(--on-pri)' : 'var(--muted)' }};{{ $period === $k ? 'background:var(--pri)' : '' }}">{{ $label }}</a>@endforeach</div></div>
        @if ($trendTotal === 0)<div class="empty"><b>Belum ada data</b>Statistik muncul setelah peminjaman pertamamu.</div>@else {!! Charts::cols($trend) !!}@endif
        <div class="legend" style="margin:8px 0 12px"><span><i style="background:var(--sun)"></i>periode berjalan</span><span><i style="background:var(--pri)"></i>periode lalu</span></div>
        <div class="mgrid"><div><b>{{ $trendTotal }}</b><span>total periode ini</span></div><div><b>{{ number_format($trendAvg, 1, ',', '.') }}</b><span>rata-rata per {{ $unitWord }}</span></div><div><b>{{ $trendMax }}</b><span>puncak tertinggi</span></div></div>
    </section>

    <section class="panel c4"><div class="ph"><h3>Barang yang paling sering kamu pinjam</h3></div>
        @if ($favorites->count()){!! Charts::hbars($favorites->map(fn ($f) => ['name' => $f->item->name, 'v' => $f->n])->all()) !!}@else<div class="empty">Belum ada riwayat.</div>@endif
    </section>
    <section class="panel c4"><div class="ph"><div><h3>Biasanya dipinjam bersamaan</h3><small>Paket yang sering diajukan mahasiswa lain</small></div></div>
        <div class="stack grow">
            @forelse ($rules as $r)
                <div class="qitem" style="cursor:default"><div class="b sm">{{ $r['label'] }}</div><div class="xs muted">{{ round($r['conf'] * 100) }}% peminjam barang pertama juga memakai yang lain</div>
                    <form method="POST" action="{{ route('cart.bundle') }}">@csrf @foreach ($r['ids'] as $id)<input type="hidden" name="items[]" value="{{ $id }}">@endforeach<button class="btn sm" style="margin-top:4px">Masukkan ke keranjang</button></form></div>
            @empty
                <div class="empty">Saran paket muncul setelah analisis berjalan.</div>
            @endforelse
        </div>
    </section>
    <section class="panel c4"><div class="ph"><h3>Kabar terbaru</h3></div>
        <ul class="feed grow">@forelse ($feed as $n)<li><span class="dt" style="{{ $n->read_at ? 'background:var(--slate)' : '' }}"></span><div><div>{{ $n->data['text'] ?? '' }}</div><div class="xs muted">{{ $n->created_at->diffForHumans() }}</div></div></li>@empty<li class="muted">Belum ada notifikasi.</li>@endforelse</ul>
    </section>
</div>

<!-- Interactive Spotlight Tour -->
<div class="tour-spotlight hidden" id="tourSpotlight" aria-hidden="true"></div>
<div class="tour-popover hidden" id="tourPopover" role="dialog" aria-modal="true" aria-labelledby="tourTitle">
    <div class="tour-pop-head">
        <span class="tour-pop-badge" id="tourBadge">Langkah 1 dari 4</span>
        <button type="button" class="ibtn" id="tourClose" style="width:28px;height:28px;" aria-label="Tutup panduan">{!! \App\Support\Icon::svg('x', 15) !!}</button>
    </div>
    <h4 id="tourTitle"></h4>
    <p id="tourDesc"></p>
    <div class="tour-pop-foot">
        <button type="button" class="btn sm ghost" id="tourSkip">Lewati</button>
        <div class="row" style="gap:6px;">
            <button type="button" class="btn sm" id="tourPrev">Kembali</button>
            <button type="button" class="btn sm pri" id="tourNext">Lanjut</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var key = 'silabar-onboarding-v1-{{ $user->id }}';
    var spot = document.getElementById('tourSpotlight');
    var pop = document.getElementById('tourPopover');
    var badge = document.getElementById('tourBadge');
    var titleEl = document.getElementById('tourTitle');
    var descEl = document.getElementById('tourDesc');
    var prevBtn = document.getElementById('tourPrev');
    var nextBtn = document.getElementById('tourNext');
    var skipBtn = document.getElementById('tourSkip');
    var closeBtn = document.getElementById('tourClose');
    var openBtn = document.getElementById('openOnboarding');
    if (!spot || !pop) return;

    var steps = [
        {
            sel: '.hero .btn.sun',
            title: '1. Mulai Ajukan Peminjaman',
            desc: 'Klik tombol ini untuk membuka Katalog, memilih tanggal pemakaian, dan memasukkan barang ke keranjang.'
        },
        {
            sel: '#side .nav a[href="{{ route('catalog') }}"]',
            title: '2. Pilih Barang & Isi Tujuan',
            desc: 'Di halaman Katalog, klik Tambah pada barang yang tersedia, lalu isi tujuan peminjaman di keranjang sebelah kanan.'
        },
        {
            sel: '.hero a[href="{{ route('loans.index') }}"]',
            title: '3. Cek Persetujuan & Tiket QR',
            desc: 'Setelah diajukan, klik tombol ini untuk memantau status pengajuan dan membuka QR Tiket saat mengambil barang di loket.'
        },
        {
            sel: '[data-pop="pop-bell"]',
            title: '4. Pantau Notifikasi & Tenggat',
            desc: 'Kabar persetujuan dan pengingat pengembalian muncul di ikon lonceng ini. Kembalikan tepat waktu agar Trust Score tetap tinggi.'
        }
    ];

    var idx = 0;

    function isVisible(el) {
        if (!el) return false;
        var r = el.getBoundingClientRect();
        return r.width > 0 && r.height > 0 && r.right > 0 && r.left < window.innerWidth;
    }

    function positionStep() {
        var s = steps[idx];
        badge.textContent = 'Langkah ' + (idx + 1) + ' dari ' + steps.length;
        titleEl.textContent = s.title;
        descEl.textContent = s.desc;
        prevBtn.style.display = idx === 0 ? 'none' : '';
        nextBtn.textContent = idx === steps.length - 1 ? 'Selesai' : 'Lanjut';

        var target = document.querySelector(s.sel);
        var pad = 6;
        var pw = pop.offsetWidth || 340;
        var ph = pop.offsetHeight || 180;

        if (isVisible(target)) {
            target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            var r = target.getBoundingClientRect();
            spot.classList.remove('hidden');
            spot.style.top = (r.top - pad) + 'px';
            spot.style.left = (r.left - pad) + 'px';
            spot.style.width = (r.width + pad * 2) + 'px';
            spot.style.height = (r.height + pad * 2) + 'px';

            var top = r.bottom + 14;
            if (top + ph > window.innerHeight - 12) {
                top = Math.max(12, r.top - ph - 14);
            }
            var left = Math.min(Math.max(12, r.left), window.innerWidth - pw - 12);
            pop.style.top = top + 'px';
            pop.style.left = left + 'px';
            pop.style.transform = 'none';
        } else {
            spot.classList.add('hidden');
            pop.style.top = '50%';
            pop.style.left = '50%';
            pop.style.transform = 'translate(-50%, -50%)';
        }
    }

    function startTour() {
        idx = 0;
        pop.classList.remove('hidden');
        positionStep();
    }

    function endTour() {
        spot.classList.add('hidden');
        pop.classList.add('hidden');
        try { localStorage.setItem(key, '1'); } catch (e) {}
    }

    try {
        if (!localStorage.getItem(key)) {
            setTimeout(startTour, 300);
        }
    } catch (e) {}

    if (openBtn) openBtn.addEventListener('click', startTour);
    if (closeBtn) closeBtn.addEventListener('click', endTour);
    if (skipBtn) skipBtn.addEventListener('click', endTour);
    prevBtn.addEventListener('click', function () {
        if (idx > 0) { idx--; positionStep(); }
    });
    nextBtn.addEventListener('click', function () {
        if (idx < steps.length - 1) { idx++; positionStep(); }
        else { endTour(); }
    });
    window.addEventListener('resize', function () {
        if (!pop.classList.contains('hidden')) positionStep();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !pop.classList.contains('hidden')) endTour();
    });
})();
</script>
@endpush
