@extends('layouts.main')

@section('title', 'Surat Lama')

@section('content')
    @push('styles')
        <style>
            .lama-hero{border:0;border-radius:24px;background:linear-gradient(120deg,#0f766e,#164e63);color:#fff;box-shadow:0 16px 45px rgba(15,118,110,.16)}
            .lama-card{border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 8px 24px rgba(15,23,42,.045)}
            .lama-input{border-radius:12px;min-height:44px}
            .lama-table th{white-space:nowrap;font-size:.83rem;color:#475569;background:#f8fafc}
            .lama-table td{vertical-align:middle;font-size:.88rem}
            .lama-table .font-number{font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
            .lama-label{display:inline-flex;align-items:center;gap:6px;padding:.3rem .65rem;border-radius:99px;background:#ccfbf1;color:#115e59;font-weight:600;font-size:.8rem}
        </style>
    @endpush

    <div class="container-fluid">
        <div class="card lama-hero mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="fw-semibold small mb-2 opacity-75"><i class="ri-archive-drawer-line me-1"></i> TOOLS • ARSIP HISTORIS</div>
                        <h3 class="fw-bold mb-2">Surat Lama</h3>
                        <div class="opacity-75">Cari arsip surat berdasarkan jenis, tahun, nomor surat, atau NIK.</div>
                    </div>
                    <div class="text-lg-end">
                        <div class="fw-semibold"><i class="ri-map-pin-line me-1"></i>{{ $scope['label'] }}</div>
                        <div class="small opacity-75">Sumber: esuket_lama • Hanya Baca</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card lama-card mb-4">
            <div class="card-body p-4">
                <form method="GET" action="{{ route('tools.surat-lama.index') }}" class="row g-3 align-items-end">
                    <div class="col-lg-4">
                        <label for="jenis" class="form-label fw-semibold">Jenis Surat</label>
                        <select class="form-select lama-input" id="jenis" name="jenis" required onchange="this.form.querySelector('#tahun').value=''; this.form.submit();">
                            <option value="">— Pilih jenis surat —</option>
                            @foreach($jenisOptions as $key => $label)
                                <option value="{{ $key }}" @selected($jenis === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2">
                        <label for="tahun" class="form-label fw-semibold">Tahun Surat</label>
                        <select class="form-select lama-input" name="tahun" id="tahun">
                            <option value="">Semua tahun</option>
                            @foreach($years as $year)
                                <option value="{{ $year }}" @selected((string) $tahun === (string) $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <label for="q" class="form-label fw-semibold">Nomor Surat / NIK</label>
                        <input type="search" class="form-control lama-input" id="q" name="q" maxlength="100"
                               value="{{ $search }}" placeholder="Cari nomor surat atau NIK...">
                    </div>
                    <div class="col-lg-2 d-flex gap-2">
                        <button class="btn btn-success flex-grow-1 rounded-3" type="submit"><i class="ri-search-line me-1"></i>Cari</button>
                        <a class="btn btn-outline-secondary rounded-3" href="{{ route('tools.surat-lama.index') }}" title="Reset filter" aria-label="Reset filter"><i class="ri-refresh-line"></i></a>
                    </div>
                </form>
            </div>
        </div>

        @if($error)
            <div class="alert alert-warning rounded-4"><i class="ri-error-warning-line me-1"></i>{{ $error }}</div>
        @elseif($jenis === '')
            <div class="card lama-card"><div class="card-body text-center p-5 text-secondary">
                <i class="ri-folder-search-line d-block mb-2" style="font-size:2.4rem"></i>
                <h5 class="fw-bold">Pilih jenis surat terlebih dahulu</h5>
                <div>Arsip yang ditampilkan akan otomatis mengikuti wilayah instansi Anda.</div>
            </div></div>
        @else
            <div class="card lama-card">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-1">{{ $jenisOptions[$jenis] }}</h5>
                            <span class="lama-label"><i class="ri-lock-line"></i> Arsip hanya-baca</span>
                        </div>
                        @if($rows)
                            <span class="text-secondary small">{{ number_format($rows->total(), 0, ',', '.') }} surat ditemukan</span>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover lama-table align-middle">
                            <thead><tr>
                                <th>No</th><th>Tanggal Surat</th><th>Nomor / Registrasi</th><th>Nama</th><th>NIK</th><th>Kelurahan</th><th class="text-center">Action</th>
                            </tr></thead>
                            <tbody>
                            @forelse(($rows ?? collect()) as $row)
                                @php
                                    $nomorSurat = \App\Http\Controllers\Tools\SuratLamaController::nomorSurat((array) $row);
                                    $tanggalSurat = $meta['date'] ? ($row->{$meta['date']} ?? '-') : '-';
                                    $namaPemohon = $meta['name'] ? ($row->{$meta['name']} ?? '-') : '-';
                                    $nikPemohon = $meta['nik'] ? ($row->{$meta['nik']} ?? '-') : '-';
                                    $namaKelurahan = $kelMap[(int) ($row->id_kel ?? -1)] ?? '-';
                                @endphp
                                <tr>
                                    <td class="text-secondary">{{ $rows->firstItem() + $loop->index }}</td>
                                    <td>{{ $tanggalSurat ?: '-' }}</td>
                                    <td class="font-number fw-semibold">{{ $nomorSurat }}</td>
                                    <td>{{ $namaPemohon ?: '-' }}</td>
                                    <td class="font-number">{{ $nikPemohon ?: '-' }}</td>
                                    <td>{{ $namaKelurahan }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('tools.surat-lama.show', ['jenis' => $jenis, 'id' => $row->{$meta['pk']}]) }}"
                                           class="btn btn-sm btn-outline-primary rounded-3" title="Preview PDF arsip" aria-label="Preview PDF arsip">
                                            <i class="ri-eye-line"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center py-5 text-secondary">Tidak ada arsip yang cocok dengan filter dan wilayah akun Anda.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($rows && $rows->hasPages())
                        <div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
                    @endif
                </div>
            </div>
        @endif
        <p class="text-secondary small mt-3"><i class="ri-information-line me-1"></i>Data diambil dari tabel arsip historis. PDF ditampilkan sebagai rekonstruksi dari data arsip, bukan salinan PDF asli atau hasil TTE.</p>
    </div>
@endsection
