@extends('layouts.app')
@section('title', 'Audit log')
@section('subtitle', 'Siapa mengubah apa dan kapan')
@section('content')
<div class="panel">
    <form method="GET" class="ph">
        <input class="in" name="q" value="{{ $q }}" placeholder="Cari pengguna, kode tiket, atau catatan" style="flex:1;min-width:200px">
        <select class="sel" name="action" style="width:auto" onchange="this.form.submit()"><option value="">Semua aksi</option>@foreach ($actions as $a)<option {{ $action === $a ? 'selected' : '' }}>{{ $a }}</option>@endforeach</select>
        <button class="btn sm pri">Cari</button>
    </form>
    <div class="tw"><table class="t"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Detail</th></tr></thead><tbody>
        @forelse ($logs as $a)
            <tr><td class="xs nowrap">{{ $a->created_at?->translatedFormat('j M Y, H.i') ?? '-' }}</td><td>{{ $a->causer?->name ?? 'Sistem' }}</td><td><b>{{ $a->action }}</b></td><td class="mono-s">{{ $a->subject_type }}</td><td class="sm muted">{{ $a->properties }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted" style="text-align:center;padding:24px;">Belum ada log aktivitas yang sesuai.</td></tr>
        @endforelse
    </tbody></table></div>
    @if ($logs->hasPages())
        <div class="pager">{{ $logs->links('pagination::simple-tailwind') }}</div>
    @endif
</div>
@endsection
