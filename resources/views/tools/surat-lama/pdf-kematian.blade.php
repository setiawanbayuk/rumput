{{-- KHUSUS Tools > Surat Lama > Surat Kematian. Rekonstruksi formulir F-2.29.
     Mengikuti format dari dokumen "S.Keterangan Kematian(1).pdf" yang diberikan.
     Bukan formulir operasional E-SUKET, bukan bukti tanda tangan asli. --}}
<style>
.f229-wrap { width: 100%; font-family: Arial, Helvetica, sans-serif; font-size: 8.6pt; line-height: 1.09; color:#111; }
.f229-head { width:100%; border-collapse:collapse; margin: 0 0 1.6mm; }
.f229-head td { padding: .10mm 0; border:0; vertical-align:top; font-size: 8.2pt; }
.f229-left { width:53%; }
.f229-head .f229-left .f229-label { width:46%; }
.f229-head .f229-left .f229-sep { width:3%; }
.f229-right { width:47%; }
.f229-code { text-align:right; font-weight:bold; margin-bottom:1.7mm; font-size:9.7pt; }
.f229-titles { text-align:center; margin-bottom:2.2mm; }
.f229-titles strong { display:block; font-size:11pt; text-decoration:underline; }
.f229-titles span { display:block; font-size:9.6pt; }
.f229-intro { margin:0 0 1.3mm; width:100%; border-collapse:collapse; }
.f229-intro td { border:0; font-size: 8.5pt; padding:0; line-height:1.1; vertical-align:top; }
.f229-intro .f229-label { width:31%; }
.f229-intro .f229-sep { width:3%; }
.f229-form { width:100%; border-collapse:collapse; table-layout:fixed; margin:0; }
.f229-form .f229-part { border: .65pt solid #333; padding:1.3mm 2mm 1.2mm; vertical-align:top; page-break-inside: avoid; }
.f229-part-title { margin:0 0 .7mm; font-weight:bold; font-size:9pt; }
.f229-rows { width:100%; border-collapse:collapse; table-layout: fixed; }
.f229-rows td { border:0; padding:.18mm 0; font-size:8.1pt; line-height:1.12; vertical-align:top; white-space:normal; word-wrap:break-word; overflow-wrap:break-word; }
.f229-num { width:5.3%; }
.f229-key { width:25%; }
.f229-colon { width:2.7%; }
.f229-val { width:67%; }
.f229-sign { width:100%; margin:2.4mm 0 0; border-collapse:collapse; page-break-inside:avoid; }
.f229-sign td { width:52%; border:0; padding:0; vertical-align:top; font-size:8.5pt; }
.f229-sign .f229-sign-right { padding-left:15mm; text-align:center; }
.f229-sign-space { height:13mm; }
.f229-signer-name { font-weight:bold; text-decoration:underline; }
.f229-record-note { margin-top:.9mm; font-size:7.1pt; line-height:1.1; color:#333; }
.f229-archive-note { position:fixed; bottom:-13mm; left:0; right:0; font-size:7pt; border-top:.4pt solid #777; padding-top:.8mm; color:#444; }
</style>
<div class="f229-wrap">
    <div class="f229-code">Kode : F-2.29</div>
    <table class="f229-head" role="presentation">
        <tr>
            <td class="f229-left">
                <table class="f229-intro" role="presentation">
                    <tr><td class="f229-label">Pemerintah Desa/Kelurahan</td><td class="f229-sep">:</td><td>{{ $kelurahan }}</td></tr>
                    <tr><td>Kecamatan</td><td>:</td><td>{{ $kecamatan }}</td></tr>
                    <tr><td>Kabupaten/Kota</td><td>:</td><td>Kediri</td></tr>
                    <tr><td>Kode Wilayah</td><td>:</td><td>{{ $f229['kodeWilayah'] ?? '-' }}</td></tr>
                </table>
            </td>
            <td class="f229-right">
                <table class="f229-intro" role="presentation">
                    <tr><td style="width:12%">Ket.</td><td>Lembar 1 : Untuk yang bersangkutan</td></tr>
                    <tr><td></td><td>Lembar 2 : Untuk UPTD/Instansi Pelaksana</td></tr>
                    <tr><td></td><td>Lembar 3 : Untuk Desa/Kelurahan</td></tr>
                    <tr><td></td><td>Lembar 4 : Untuk Kecamatan</td></tr>
                </table>
            </td>
        </tr>
    </table>
    <div class="f229-titles"><strong>SURAT KETERANGAN KEMATIAN</strong><span>No : {{ $nomor }}</span></div>
    <table class="f229-intro" role="presentation">
        <tr><td class="f229-label">Nama Kepala Keluarga</td><td class="f229-sep">:</td><td>{{ $f229['namaKK'] ?? '-' }}</td></tr>
        <tr><td>Nomor Kartu Keluarga</td><td>:</td><td>{{ $f229['noKK'] ?? '-' }}</td></tr>
    </table>
    <table class="f229-form" role="presentation">
        <tbody>
            <tr><td class="f229-part">
                <div class="f229-part-title">JENAZAH</div>
                <table class="f229-rows" role="presentation">
                    @foreach(($f229['jenazah'] ?? []) as $r)
                        <tr>
                            <td class="f229-num">{{ $loop->iteration }}.</td>
                            <td class="f229-key">{{ $r['label'] }}</td>
                            <td class="f229-colon">:</td>
                            <td class="f229-val">{{ $r['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </td></tr>
            @foreach(($f229['related'] ?? []) as $part)
                <tr><td class="f229-part">
                    <div class="f229-part-title">{{ $part['title'] }}</div>
                    <table class="f229-rows" role="presentation">
                        @foreach(($part['rows'] ?? []) as $r)
                            <tr>
                                <td class="f229-num">{{ $loop->iteration }}.</td>
                                <td class="f229-key">{{ $r['label'] }}</td>
                                <td class="f229-colon">:</td>
                                <td class="f229-val">{{ $r['value'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td></tr>
            @endforeach
        </tbody>
    </table>
    <table class="f229-sign" role="presentation">
        <tr><td></td><td class="f229-sign-right">Kediri, {{ $tanggal }}<br>{{ $upper($officialTitle) }}</td></tr>
        <tr><td></td><td class="f229-sign-right f229-sign-space"></td></tr>
        <tr><td></td><td class="f229-sign-right"><span class="f229-signer-name">{{ $officialName }}</span><br>@if($nipLurahArsip !== '-') NIP. {{ $nipLurahArsip }} @endif
        <div class="f229-record-note">Tanda tangan historis tidak tersedia pada arsip.</div></td></tr>
    </table>
</div>
<div class="f229-archive-note"><strong>REKONSTRUKSI DATA SURAT LAMA</strong> — Bukan PDF atau tanda tangan asli; data bersumber dari arsip <strong>esuket_lama</strong>.</div>
