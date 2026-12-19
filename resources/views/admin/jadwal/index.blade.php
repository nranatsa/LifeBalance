@extends('layouts.spark')

@section('title', 'Jadwal Praktik')
@section('page_title', 'Jadwal Praktik Terapis')
@section('page_subtitle', 'Jam praktik mingguan ini dipakai sistem untuk menjadwalkan pasien secara otomatis.')

@section('content')
{{-- Tambah jadwal --}}
<div class="card border-light shadow-sm p-4 mb-4">
    <h5 class="card-title mb-3">Tambah Jam Praktik</h5>
    <form action="{{ route('admin.jadwal.store') }}" method="POST" class="row g-3 align-items-end">
        @csrf
        <div class="col-md-3">
            <label class="form-label-custom">Terapis</label>
            <select name="terapis_id" id="tambah-terapis" class="form-select-custom" required>
                <option value="">Pilih terapis</option>
                @foreach ($terapis as $t)
                    <option value="{{ $t->id }}" @selected(old('terapis_id', $dipilih) == $t->id)>{{ $t->user->nama_lengkap }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label-custom">Hari</label>
            <select name="hari" class="form-select-custom" required>
                @foreach ($hari as $h)
                    <option value="{{ $h }}" @selected(old('hari') === $h)>{{ $h }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label-custom">Jam Mulai</label>
            <input type="time" name="jam_mulai" class="form-control-custom" value="{{ old('jam_mulai', '09:00') }}" required>
        </div>
        <div class="col-md-2">
            <label class="form-label-custom">Jam Selesai</label>
            <input type="time" name="jam_selesai" class="form-control-custom" value="{{ old('jam_selesai', '15:00') }}" required>
        </div>
        <div class="col-md-1">
            <label class="form-label-custom">Kuota</label>
            <input type="number" name="kuota_harian" min="1" class="form-control-custom" value="{{ old('kuota_harian', 6) }}" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn-custom btn-custom-primary w-100"><i class="bi bi-plus-lg"></i> Tambah</button>
        </div>
    </form>
</div>

{{-- Filter terapis --}}
@if ($terapis->count() > 1)
<nav class="jadwal-filter mb-4" aria-label="Tampilkan jadwal terapis">
    <span class="jadwal-filter-label"><i class="bi bi-funnel"></i> Tampilkan:</span>
    <a href="{{ route('admin.jadwal.index') }}" data-filter-terapis="" class="jadwal-pill {{ $dipilih ? '' : 'active' }}" @if (! $dipilih) aria-current="true" @endif>
        Semua terapis <span class="jadwal-pill-count">{{ $terapis->count() }}</span>
    </a>
    @foreach ($terapis as $t)
        <a href="{{ route('admin.jadwal.index', ['terapis' => $t->id]) }}" data-filter-terapis="{{ $t->id }}"
           class="jadwal-pill {{ $dipilih === $t->id ? 'active' : '' }}" @if ($dipilih === $t->id) aria-current="true" @endif>
            <img src="{{ $t->user->avatar_url }}" alt="" class="jadwal-pill-avatar">
            {{ $t->user->nama_lengkap }}
            <span class="jadwal-pill-count" title="Jumlah hari praktik">{{ $t->jadwalPraktik->pluck('hari')->unique()->count() }} hari</span>
        </a>
    @endforeach
</nav>
@endif

{{-- Daftar per terapis --}}
@forelse ($terapis as $t)
    <div class="card border-light shadow-sm p-4 mb-4 {{ $dipilih && $dipilih !== $t->id ? 'd-none' : '' }}" data-jadwal-terapis="{{ $t->id }}">
        <div class="d-flex align-items-center gap-3 mb-3">
            <img src="{{ $t->user->avatar_url }}" alt="" style="width: 44px; height: 44px; border-radius: 12px; object-fit: cover;">
            <div>
                <h5 class="card-title mb-0">{{ $t->user->nama_lengkap }}</h5>
                <small class="text-muted">{{ $t->spesialisasi ?: 'Terapis' }} · {{ $t->jadwalPraktik->count() }} jam praktik</small>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table-custom">
                <thead><tr><th>Hari</th><th>Mulai</th><th>Selesai</th><th>Kuota Harian</th><th class="text-center">Aksi</th></tr></thead>
                <tbody>
                @forelse ($t->jadwalPraktik->sortBy(fn ($j) => array_search($j->hari, $hari)) as $j)
                    <tr>
                        <td>
                            <select name="hari" form="form-jadwal-{{ $j->id }}" class="form-select-custom form-control-custom-sm">
                                @foreach ($hari as $h)
                                    <option value="{{ $h }}" @selected($j->hari === $h)>{{ $h }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="time" name="jam_mulai" form="form-jadwal-{{ $j->id }}" class="form-control-custom form-control-custom-sm" value="{{ substr($j->jam_mulai, 0, 5) }}"></td>
                        <td><input type="time" name="jam_selesai" form="form-jadwal-{{ $j->id }}" class="form-control-custom form-control-custom-sm" value="{{ substr($j->jam_selesai, 0, 5) }}"></td>
                        <td><input type="number" name="kuota_harian" min="1" form="form-jadwal-{{ $j->id }}" class="form-control-custom form-control-custom-sm" value="{{ $j->kuota_harian }}"></td>
                        <td>
                            <div class="d-flex justify-content-center gap-1">
                                <button type="submit" form="form-jadwal-{{ $j->id }}" class="table-btn-action" title="Simpan"><i class="bi bi-check-lg"></i></button>
                                <button type="submit" form="hapus-jadwal-{{ $j->id }}" class="table-btn-action delete" title="Hapus"><i class="bi bi-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada jam praktik. Terapis ini tidak akan menerima pasien otomatis.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @foreach ($t->jadwalPraktik as $j)
            <form action="{{ route('admin.jadwal.update', $j) }}" method="POST" id="form-jadwal-{{ $j->id }}">
                @csrf @method('PUT')
                <input type="hidden" name="terapis_id" value="{{ $t->id }}">
            </form>
            <form action="{{ route('admin.jadwal.destroy', $j) }}" method="POST" id="hapus-jadwal-{{ $j->id }}" data-confirm="Hapus jam praktik ini?">
                @csrf @method('DELETE')
            </form>
        @endforeach
    </div>
@empty
    <div class="alert-custom alert-custom-primary">
        <i class="bi bi-info-circle-fill alert-custom-icon"></i>
        <div class="alert-custom-content">Belum ada terapis aktif. Tambahkan terapis terlebih dahulu.</div>
    </div>
@endforelse
@endsection

@push('styles')
<style>
    .jadwal-filter { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .jadwal-filter-label { font-size: .85rem; font-weight: 600; color: var(--text-muted-green); margin-right: .25rem; }
    .jadwal-pill {
        display: inline-flex; align-items: center; gap: .5rem; min-height: 44px; padding: .35rem .9rem .35rem .45rem;
        border-radius: 999px; background: #fff; border: 1px solid var(--border-light);
        font-size: .88rem; font-weight: 600; color: var(--text-main); text-decoration: none; transition: all .15s ease;
    }
    .jadwal-pill:first-of-type { padding-left: .9rem; }
    .jadwal-pill:hover { border-color: var(--brand-forest-medium); color: var(--brand-forest-dark); }
    .jadwal-pill.active { background: var(--brand-forest-dark); border-color: var(--brand-forest-dark); color: #fff; }
    .jadwal-pill-avatar { width: 30px; height: 30px; border-radius: 50%; object-fit: cover; }
    .jadwal-pill-count { font-size: .75rem; font-weight: 700; padding: .1rem .5rem; border-radius: 999px; background: #EEF2F1; color: var(--text-muted-green); }
    .jadwal-pill.active .jadwal-pill-count { background: var(--brand-lime); color: var(--brand-forest-dark); }
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Tampilkan hanya jadwal terapis yang dipilih, tanpa memuat ulang halaman.
    var kartu = document.querySelectorAll('[data-jadwal-terapis]');
    var pill = document.querySelectorAll('[data-filter-terapis]');
    var pilihTambah = document.getElementById('tambah-terapis');

    function tampilkan(id) {
        kartu.forEach(function (k) { k.classList.toggle('d-none', id !== '' && k.dataset.jadwalTerapis !== id); });
        pill.forEach(function (p) {
            var aktif = p.dataset.filterTerapis === id;
            p.classList.toggle('active', aktif);
            if (aktif) { p.setAttribute('aria-current', 'true'); } else { p.removeAttribute('aria-current'); }
        });
        if (pilihTambah && id !== '') pilihTambah.value = id;
        var url = new URL(window.location.href);
        if (id) { url.searchParams.set('terapis', id); } else { url.searchParams.delete('terapis'); }
        history.replaceState(null, '', url);
    }

    pill.forEach(function (p) {
        p.addEventListener('click', function (e) { e.preventDefault(); tampilkan(p.dataset.filterTerapis); });
    });
    // memilih terapis di form "Tambah Jam Praktik" ikut menyaring daftar di bawahnya
    if (pilihTambah) pilihTambah.addEventListener('change', function () { tampilkan(pilihTambah.value); });
})();
</script>
@endpush
