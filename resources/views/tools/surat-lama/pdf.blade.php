<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $title }} - Rekonstruksi Surat Lama</title>
<style>
    /* KHUSUS Tools > Surat Lama. Semua jenis memakai model surat SUKET yang
       sama: tidak ada garis, kotak, atau header tabel pada bagian isi.
       Ukuran kertas tetap mengikuti SuratLamaController (tidak diubah). */
    @page { margin: 12mm 12mm 18mm 12mm; }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
        color: #111; font-family: Arial, Helvetica, sans-serif;
        font-size: 10pt; line-height: 1.20;
    }

    /* Kop, lambang, garis dan hierarki teks meniru PDF SUKET acuan. */
    table.masthead { width: 100%; border-collapse: collapse; border-spacing: 0; margin-bottom: 8mm;
        border-bottom: 3px double #111; }
    .masthead td { border: 0; padding: 0 0 1.8mm; vertical-align: middle; }
    .masthead .emblem { width: 27mm; text-align: left; }
    .masthead .emblem img { width: 25mm; height: auto; }
    .masthead .agency { text-align: center; padding-right: 12mm; }
    .agency .city, .agency .district { font-size: 13pt; line-height: 1.17; }
    .agency .village { font-size: 14.5pt; font-weight: bold; line-height: 1.14; }
    .agency .contact { margin-top: 0.9mm; font-size: 8.5pt; line-height: 1.16; }
    .document-title { margin: 0; text-align: center; font-size: 10.9pt; font-weight: bold;
        text-decoration: underline; line-height: 1.2; word-wrap: break-word; }
    .document-number { margin: 0 0 5.8mm; text-align: center; font-size: 9.7pt; line-height: 1.20; }

    /* Hanya tampilan daftar label : nilai seperti surat pada contoh.
       Table dipakai untuk menjaga titik dua sejajar saat data panjang, tanpa
       satu pun border maupun latar tabel pada hasil PDF. */
    .letter-content { margin-left: 12mm; margin-right: 6mm; }
    .statement { margin: 0 0 0.8mm; text-align: left; }
    .statement.intro { margin: 3.5mm 0 1.5mm; }
    .official-fields, .letter-fields { width: 100%; table-layout: fixed;
        border-collapse: collapse; border-spacing: 0; border: none; }
    .official-fields { margin-left: 6mm; width: calc(100% - 6mm); }
    .letter-fields { margin-left: 5.5mm; width: calc(100% - 5.5mm); }
    .official-fields tr, .letter-fields tr { page-break-inside: avoid; page-break-after: auto; }
    .official-fields td, .letter-fields td { padding: 0.25mm 0; border: none;
        background: transparent; vertical-align: top; font-size: 9.6pt;
        line-height: 1.23; white-space: normal; overflow-wrap: break-word; word-wrap: break-word; }
    .field-order { width: 6%; }
    .field-label { width: 39%; }
    .field-colon { width: 3.5%; text-align: center; }
    .field-value { width: 51.5%; white-space: pre-line; overflow-wrap: break-word;
        word-wrap: break-word; word-break: break-word; }
    .official-fields .field-label { width: 45%; }
    .official-fields .field-colon { width: 3.5%; }
    .official-fields .field-value { width: 51.5%; }
    .section { margin: 3.7mm 0 0; page-break-inside: auto; }
    .section-heading { margin: 0 0 0.9mm; page-break-after: avoid;
        font-size: 10pt; line-height: 1.23; font-weight: normal; }
    .first-section { margin-top: 0; }
    .first-section .section-heading { margin-left: 6mm; font-style: italic; }
    .closing { margin: 4.7mm 0 7mm; text-align: left; font-size: 10pt; }
    .final-block { page-break-inside: avoid; margin-top: 5mm; }
    .signature { width: 100%; table-layout: fixed; border-collapse: collapse; border-spacing: 0;
        page-break-inside: avoid; }
    .signature td { width: 50%; border: 0; padding: 0 3mm; text-align: center;
        vertical-align: top; font-size: 9.7pt; line-height: 1.23; }
    .signature .signed-space { height: 30mm; }
    .signature .signer { font-weight: bold; text-decoration: underline; }
    .archive-note { margin-top: 1.2mm; font-size: 7.3pt; line-height: 1.18; font-weight: normal; }
    .camat-signature { width: 50%; margin: 5mm 0 0 50%; text-align: center;
        page-break-inside: avoid; font-size: 9.7pt; }
    .camat-signature .signed-space { height: 20mm; }
    .camat-signature .signer { font-weight: bold; text-decoration: underline; }

    /* Keterangan rekonstruksi wajib, bukan label BSrE/TTE yang tidak ada. */
    .archive-footer { position: fixed; bottom: -13mm; left: 0; right: 0;
        border-top: 0.5px solid #888; padding-top: 1mm;
        font-size: 7pt; line-height: 1.17; color: #444; }
</style>
</head>
<body>
@php
    // Lambang yang sama persis dari templates.zip, tidak diubah.
    $logoPath = resource_path('views/tools/surat-lama/assets/lambang-kota-kediri.png');
    $logoDataUri = is_file($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';
    $upper = fn ($value) => function_exists('mb_strtoupper')
        ? mb_strtoupper((string) $value, 'UTF-8') : strtoupper((string) $value);
    $displayTitle = trim((string) $title) !== '' ? (string) $title : 'SURAT LAMA';
    $kelName = ($kelurahan !== '' && $kelurahan !== '-') ? $upper($kelurahan) : '-';
    $kecName = ($kecamatan !== '' && $kecamatan !== '-') ? $upper($kecamatan) : '-';
    $addressLine = $alamatInstansi !== '-' ? $alamatInstansi : '';
    if ($teleponInstansi !== '-') $addressLine .= ($addressLine !== '' ? '  ' : '') . 'Telp. ' . $teleponInstansi;
    if ($kodeWilayah !== '-') $addressLine .= ($addressLine !== '' ? '  ' : '') . 'Kode Pos ' . $kodeWilayah;
    $pemohonName = ($namaPemohon !== '-') ? $namaPemohon : '...............................';
    // Pengambilan nama/jabatan/NIP tetap dari arsip, persis seperti patch sebelumnya.
    $officialName = ($namaLurahArsip !== '-') ? $namaLurahArsip : '...............................';
    $officialTitle = ($jabatanLurah !== '-') ? $jabatanLurah : 'LURAH ' . $kelName;
    $allSections = array_merge($sections, $childSections);
    // Konversi nomor abjad tanpa pembatas panjang (a, ..., z, aa, ...).
    $rowLetter = static function ($index) {
        $label = '';
        $index = (int) $index + 1;
        while ($index > 0) {
            $index--;
            $label = chr(97 + ($index % 26)) . $label;
            $index = intdiv($index, 26);
        }
        return $label . '.';
    };
    // Utilitas presentasi untuk EMPAT model PDF arsip khusus, tanpa query
    // dan tanpa perubahan data dari SuratLamaPdfBuilder.
    $slNormalize = static function ($s): string {
        $s = preg_replace('/\s*\(kode arsip\)/iu', '', trim((string) $s));
        $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    };
    $slEntryRows = [];
    foreach ($sections as $sid => $section) {
        foreach (($section['rows'] ?? []) as $rid => $row) {
            $slEntryRows[] = ['key' => 'm' . $sid . '_' . $rid, 'source' => 'main',
                'section' => $section['title'], 'label' => $row['label'], 'value' => $row['value']];
        }
    }
    foreach ($childSections as $sid => $section) {
        foreach (($section['rows'] ?? []) as $rid => $row) {
            $slEntryRows[] = ['key' => 'c' . $sid . '_' . $rid, 'source' => 'child',
                'section' => $section['title'], 'label' => $row['label'], 'value' => $row['value']];
        }
    }
    $slUsed = [];
    $slTake = static function ($names, string $source = 'main', ?string $group = null) use ($slEntryRows, $slNormalize, &$slUsed): string {
        foreach ((array) $names as $name) {
            $wanted = $slNormalize($name);
            foreach ($slEntryRows as $row) {
                if ($row['source'] !== $source || $slNormalize($row['label']) !== $wanted
                    || ($group !== null && $slNormalize($row['section']) !== $slNormalize($group))) continue;
                $value = trim((string) $row['value']);
                if ($value === '' || $value === '-') continue;
                $slUsed[$row['key']] = true;
                return $value;
            }
        }
        return '-';
    };
    $slIgnoredExtra = ['tanggal surat','tanggal surat kecamatan', 'tanggal registrasi',
        'kode jenis surat kelurahan','kode jenis surat kecamatan',
        'nomor urut surat kelurahan', 'nomor urut surat kecamatan','no kel'];
    $slRemaining = static function (string $source = 'main') use ($slEntryRows, $slNormalize, &$slUsed, $slIgnoredExtra): array {
        $rows = [];
        foreach ($slEntryRows as $row) {
            $value = trim((string) ($row['value'] ?? ''));
            if ($row['source'] !== $source || isset($slUsed[$row['key']])
                || $value === '' || $value === '-'
                || in_array($slNormalize($row['label']), $slIgnoredExtra, true)) continue;
            $rows[] = $row;
        }
        return $rows;
    };
@endphp

@if($jenis === 'surat_kematian')
    @include('tools.surat-lama.pdf-kematian')
@elseif($jenis === 'surat_penghasilan')
    @include('tools.surat-lama.pdf-penghasilan')
@elseif($jenis === 'surat_kk')
    @include('tools.surat-lama.pdf-kk')
@elseif($jenis === 'surat_ktp')
    @include('tools.surat-lama.pdf-ktp')
@elseif($jenis === 'surat_kelahiran')
    @include('tools.surat-lama.pdf-kelahiran')
@else
<div class="letter">
    <table class="masthead" role="presentation">
        <tr>
            <td class="emblem">
                @if($logoDataUri !== '')
                    <img src="{{ $logoDataUri }}" alt="Lambang Kota Kediri">
                @endif
            </td>
            <td class="agency">
                <div class="city">PEMERINTAH KOTA KEDIRI</div>
                @if($kecName !== '-') <div class="district">KECAMATAN {{ $kecName }}</div> @endif
                @if($kelName !== '-') <div class="village">KELURAHAN {{ $kelName }}</div> @endif
                @if($addressLine !== '') <div class="contact">{{ $addressLine }}</div> @endif
            </td>
        </tr>
    </table>

    <div class="document-title">{{ $upper($displayTitle) }}</div>
    <div class="document-number">Nomor : {{ $nomor }}</div>

    <div class="letter-content">
        <div class="statement">1. Yang bertanda tangan di bawah ini :</div>
        <table class="official-fields" role="presentation">
            <colgroup><col style="width:45%"><col style="width:3.5%"><col style="width:51.5%"></colgroup>
            <tr><td class="field-label">Nama</td><td class="field-colon">:</td><td class="field-value">{{ $officialName }}</td></tr>
            <tr><td class="field-label">Jabatan</td><td class="field-colon">:</td><td class="field-value">{{ $officialTitle }}</td></tr>
        </table>
        <div class="statement intro">Dengan ini menerangkan atas pernyataan yang bersangkutan bahwa :</div>

        @foreach($allSections as $section)
            <div class="section {{ $loop->first ? 'first-section' : '' }}">
                @if($loop->first)
                    {{-- Pada SUKET identitas dimulai langsung dari a., b., ... .
                         Kelompok lain tetap punya judul agar data arsip tidak hilang. --}}
                    @unless(in_array(strtolower(trim((string) $section['title'])), ['identitas pemohon'], true))
                        <div class="section-heading">{{ $section['title'] }} :</div>
                    @endunless
                @else
                    <div class="section-heading">{{ $loop->iteration }}. {{ $section['title'] }} :</div>
                @endif
                <table class="letter-fields" role="presentation">
                    <colgroup>
                        <col style="width:6%"><col style="width:39%">
                        <col style="width:3.5%"><col style="width:51.5%">
                    </colgroup>
                    @foreach($section['rows'] as $row)
                        <tr>
                            <td class="field-order">{{ $loop->parent->first ? $rowLetter($loop->index) : '' }}</td>
                            <td class="field-label">{{ $row['label'] }}</td>
                            <td class="field-colon">:</td>
                            <td class="field-value">{{ $row['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach

        <div class="final-block">
            <div class="closing">{{ count($allSections) + 1 }}. @if(in_array($jenis, ['surat_domisili', 'surat_kelahiran', 'surat_kk', 'surat_pernyataan', 'surat_pindah', 'surat_sktm'], true))Demikian Surat Ini Dibuat Sebagai Data Surat Lama Untuk Keperluan Arsip.@else Demikian surat ini dibuat sebagai rekonstruksi data surat lama untuk keperluan penelusuran arsip.@endif</div>
            <table class="signature" role="presentation">
                <tr>
                    <td></td><td>Kediri, {{ $tanggal }}</td>
                </tr>
                <tr>
                    <td>{{ $isF229 ? '' : 'Pemohon' }}</td>
                    <td>Mengetahui,<br>{{ $upper($officialTitle) }}</td>
                </tr>
                <tr><td class="signed-space"></td><td class="signed-space"></td></tr>
                <tr>
                    <td>
                        @unless($isF229)<span class="signer">{{ $pemohonName }}</span>@endunless
                    </td>
                    <td>
                        <span class="signer">{{ $officialName }}</span><br>
                        @if($nipLurahArsip !== '-') NIP. {{ $nipLurahArsip }} @endif
                        <div class="archive-note">{{ $isF229 ? 'Tanda tangan tidak tersedia pada arsip' : 'Tanpa bukti tanda tangan/TTE asli' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        @if($jenis === 'surat_sktm' && ($nomor !== '-' || $namaCamatArsip !== '-'))
            <div class="camat-signature">
                Mengetahui,<br>{{ $jabatanCamat !== '-' ? $upper($jabatanCamat) : 'CAMAT ' . $kecName }}
                <div class="signed-space"></div>
                <span class="signer">{{ $namaCamatArsip !== '-' ? $namaCamatArsip : '...............................' }}</span><br>
                @if($nipCamatArsip !== '-') NIP. {{ $nipCamatArsip }} @endif
                <div class="archive-note">Tanpa tanda tangan elektronik</div>
            </div>
        @endif
    </div>
</div>
<div class="archive-footer">
    <strong>REKONSTRUKSI SURAT LAMA</strong> — Berdasarkan database <strong>esuket_lama</strong>;
    bukan PDF asli, bukan bukti tanda tangan basah/TTE, dan bukan dokumen bersertifikasi BSrE.
</div>
@endif
</body>
</html>
