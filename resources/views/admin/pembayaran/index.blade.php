@extends('layouts.spark')

@section('title', 'Pembayaran')
@section('page_title', 'Pembayaran')
@section('page_subtitle', 'Pasien membayar di klinik setelah sesi selesai; admin mencatatnya di sini.')
@section('page_actions')
    <a href="{{ route('admin.pembayaran.create') }}" class="btn-custom btn-custom-primary">
        <i class="bi bi-plus-lg"></i> Catat Pembayaran
        @if ($menungguBayar > 0)<span class="badge bg-light text-dark ms-1">{{ $menungguBayar }}</span>@endif
    </a>
@endsection

@section('content')
<div class="card border-light shadow-sm p-4">
    <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="row g-2 align-items-end mb-3" role="search">
        <div class="col-lg-4 col-md-12">
            <label for="f-q" class="form-label-custom">Cari kode reservasi</label>
            <div class="position-relative">
                <i class="bi bi-search position-absolute text-muted" style="left: 14px; top: 50%; transform: translateY(-50%); pointer-events: none;" aria-hidden="true"></i>
                <input type="search" id="f-q" name="q" value="{{ request('q') }}" maxlength="50" autocomplete="off"
                       class="form-control-custom" style="padding-left: 40px;" placeholder="Contoh: LB-261208-WA1HT">
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <label for="f-status" class="form-label-custom">Status</label>
            <select id="f-status" name="status" class="form-select-custom" onchange="this.form.submit()">
                <option value="">Semua status</option>
                @foreach (['lunas' => 'Lunas', 'ditolak' => 'Dibatalkan'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <label for="f-tanggal" class="form-label-custom">Tanggal bayar</label>
            <input type="text" id="f-tanggal" name="tanggal" data-datepicker value="{{ request('tanggal') }}"
                   class="form-control-custom" placeholder="Semua tanggal" onchange="this.form.submit()">
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <label for="f-metode" class="form-label-custom">Metode</label>
            <select id="f-metode" name="metode" class="form-select-custom" onchange="this.form.submit()">
                <option value="">Semua metode</option>
                @foreach (\App\Models\Pembayaran::METODE as $v => $l)
                    <option value="{{ $v }}" @selected(request('metode') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-2 col-md-12 col-6 d-flex gap-2">
            <button type="submit" class="btn-custom btn-custom-primary flex-grow-1 justify-content-center"><i class="bi bi-search"></i> Cari</button>
            @if ($adaFilter)
                <a href="{{ route('admin.pembayaran.index') }}" class="btn-custom btn-custom-light" title="Hapus semua filter" aria-label="Hapus semua filter"><i class="bi bi-x-lg"></i></a>
            @endif
        </div>
    </form>

    @if ($adaFilter)
        <p class="small text-muted mb-3">
            @php
                $keterangan = [];
                if (request('q')) $keterangan[] = 'dengan kode mengandung "'.request('q').'"';
                if (request('tanggal')) $keterangan[] = 'pada '.\Illuminate\Support\Carbon::parse(request('tanggal'))->translatedFormat('d M Y');
            @endphp
            Ditemukan <strong class="text-dark">{{ $pembayaran->total() }}</strong> pembayaran{{ $keterangan ? ' '.implode(' ', $keterangan) : '' }}.
        </p>
    @endif

    <div class="table-responsive">
        <table class="table-custom">
            <thead><tr><th>Tanggal Bayar</th><th>Kode Booking</th><th>Pasien</th><th>Paket</th><th>Metode</th><th>Total</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
            <tbody>
            @forelse ($pembayaran as $p)
                <tr>
                    <td class="text-nowrap">{{ ($p->tanggal_bayar ?? $p->created_at)->translatedFormat('d M Y H:i') }}</td>
                    <td class="table-order-id">{{ $p->reservasi?->kode_booking ?? '-' }}</td>
                    <td>{{ $p->reservasi?->pasien?->user?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $p->reservasi?->paket?->nama_paket ?? '-' }}</td>
                    <td>{{ \App\Models\Pembayaran::METODE[$p->metode_pembayaran] ?? ucfirst($p->metode_pembayaran) }}</td>
                    <td class="table-amount">Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</td>
                    <td>@include('partials.spark.status-badge', ['status' => $p->status_pembayaran])</td>
                    <td class="text-center text-nowrap">
                        <a href="{{ route('admin.pembayaran.show', $p) }}" class="table-btn-action" title="Detail"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('admin.pembayaran.edit', $p) }}" class="table-btn-action" title="Edit"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">{{ $adaFilter ? 'Tidak ada pembayaran yang cocok dengan filter.' : 'Belum ada pembayaran tercatat.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $pembayaran->links() }}</div>
</div>
@endsection
