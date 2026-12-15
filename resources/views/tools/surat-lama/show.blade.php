@extends('layouts.main')

@section('title', 'Preview Surat Lama')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <div class="text-secondary small"><i class="ri-archive-drawer-line me-1"></i> Surat Lama • {{ $scope['label'] }}</div>
            <h4 class="fw-bold mb-1">{{ $jenisLabel }}</h4>
            <div class="text-secondary small">Nomor / Registrasi: <strong>{{ $nomor }}</strong></div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary rounded-3"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
            <a href="{{ route('tools.surat-lama.show', ['jenis' => $jenis, 'id' => $record->{$meta['pk']}, 'pdf' => 1]) }}"
               class="btn btn-outline-primary rounded-3" target="_blank" rel="noopener"><i class="ri-printer-line me-1"></i>Cetak PDF</a>
            <a href="{{ route('tools.surat-lama.show', ['jenis' => $jenis, 'id' => $record->{$meta['pk']}, 'pdf' => 1, 'download' => 1]) }}"
               class="btn btn-success rounded-3"><i class="ri-download-2-line me-1"></i>Download PDF</a>
        </div>
    </div>
    <div class="alert alert-info rounded-3 mb-3" role="status">
        <i class="ri-information-line me-1"></i>
        <strong>Dokumen Arsip:</strong> Dokumen Ini Histori Surat Lama <code>2019 - 2026</code>.
        PDF Arsip Dan Tidak Memiliki Tanda Tangan Elektronik Baru.
    </div>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <strong><i class="ri-file-pdf-2-line me-2 text-danger"></i>Preview PDF Surat Lama</strong>
            <span class="badge bg-light text-secondary border">Hanya baca</span>
        </div>
        <div class="card-body p-2 p-md-3" style="background:#e2e8f0">
            <iframe
                title="Preview PDF {{ $jenisLabel }}"
                src="{{ route('tools.surat-lama.show', ['jenis' => $jenis, 'id' => $record->{$meta['pk']}, 'pdf' => 1]) }}#toolbar=1"
                style="display:block;width:100%;height:min(78vh,1000px);min-height:540px;border:0;border-radius:12px;background:#fff"
                loading="eager"></iframe>
            <div class="text-secondary text-center small mt-2">
                Jika Preview PDF tidak didukung browser, gunakan tombol Cetak PDF atau Download PDF.
            </div>
        </div>
    </div>
</div>
@endsection
