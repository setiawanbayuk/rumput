{{-- KHUSUS surat_ktp, layout sesuai contoh ktp.pdf (F-1.21).
     Kotak pas foto / cap jempol / spesimen kosong karena bukan arsip biometrik asli. --}}
<style>
.sl-ktp {font-family:Arial,Helvetica,sans-serif; color:#111;font-size:9pt;line-height:1.18;}
.sl-ktp .code {float:right;border:1pt solid #222;padding:1.2mm 5mm;font-size:10pt;font-weight:bold;}
.sl-ktp .head {clear:both;text-align:center;margin:8mm 0 7mm;}
.sl-ktp .head strong {display:block;font-size:11pt;}.sl-ktp .head span {display:block;font-size:9.5pt;}
.sl-ktp .regions {width:80%;border-collapse:separate;border-spacing:0 1.4mm;margin-bottom:7mm;}
.sl-ktp .regions td {vertical-align:middle;border:0;padding:0;}
.sl-ktp .regions .label {width:42%;font-size:8.5pt;}.sl-ktp .regions .sep {width:3%;}
.sl-ktp .regions .number {width:10%;border:.55pt solid #444;padding:.8mm 1mm;}
.sl-ktp .regions .place {width:45%;border:.55pt solid #444;padding:.8mm 1mm;}
.sl-ktp .rows {width:100%;border-collapse:separate;border-spacing:0 1.8mm;table-layout:fixed;}
.sl-ktp .rows td {border:.55pt solid #444;padding:1.2mm 1.5mm;vertical-align:middle;word-wrap:break-word;}
.sl-ktp .rows .field {width:32%;font-weight:normal;}.sl-ktp .rows .value {width:68%;}
.sl-ktp .addr {margin:1mm 0 2mm 33%;font-size:8.5pt;}
.sl-ktp .boxes {border-collapse:collapse;width:70%;table-layout:fixed;margin-top:7mm;}
.sl-ktp .boxes td {border:.65pt solid #333;text-align:center;vertical-align:top;height:29mm;padding:1mm;font-size:8pt;}
.sl-ktp .sign {border-collapse:collapse;width:100%;margin-top:6mm;page-break-inside:avoid;}
.sl-ktp .sign td {border:0;width:50%;text-align:center;vertical-align:top;font-size:8.7pt;}
.sl-ktp .sign-gap {height:28mm;}.sl-ktp .signer {font-weight:bold;text-decoration:underline;}
.sl-ktp .other {font-size:8pt;margin:4mm 0;}
@page {margin:12mm 12mm 18mm 12mm;}
</style>
@php
 $slKtpNama = $slTake('Nama Lengkap');
 $slKtpKK = $slTake('Nomor Kartu Keluarga');
 $slKtpNIK = $slTake('NIK');
 $slKtpAddress = $slTake('Alamat');
 $slKtpRT = $slTake('No Rt'); $slKtpRW = $slTake('No Rw');
 $slKtpPos = $slTake('Kode Pos');
 $slKtpType = $slTake('Jenis Permohonan');
 $slKtpLeftovers = $slRemaining();
@endphp
<div class="sl-ktp">
  <div class="code">F-1.21</div>
  <div class="head"><strong>FORMULIR PERMOHONAN KARTU TANDA PENDUDUK (KTP) WARGA NEGARA INDONESIA</strong><span>Nomor Register : {{ $nomor }}</span></div>
  <table class="regions">
   <tr><td class="label">PEMERINTAH PROVINSI</td><td class="sep">:</td><td class="number">35</td><td class="place">JAWA TIMUR</td></tr>
   <tr><td class="label">PEMERINTAH KOTA</td><td>:</td><td class="number">71</td><td class="place">KOTA KEDIRI</td></tr>
   <tr><td class="label">KECAMATAN</td><td>:</td><td class="number">-</td><td class="place">{{ $kecName }}</td></tr>
   <tr><td class="label">KELURAHAN/DESA</td><td>:</td><td class="number">{{ $kodeInstansi }}</td><td class="place">{{ $kelName }}</td></tr>
   <tr><td class="label">PERMOHONAN KTP</td><td>:</td><td class="number"></td><td class="place">{{ $slKtpType }}</td></tr>
  </table>
  <table class="rows">
   <tr><td class="field">1. Nama Lengkap</td><td class="value">{{ $slKtpNama }}</td></tr>
   <tr><td class="field">2. No. KK</td><td class="value">{{ $slKtpKK }}</td></tr>
   <tr><td class="field">3. N I K</td><td class="value">{{ $slKtpNIK }}</td></tr>
   <tr><td class="field">4. Alamat</td><td class="value">{{ $slKtpAddress }}</td></tr>
  </table>
  <div class="addr">RT &nbsp; {{ $slKtpRT }} &nbsp;&nbsp;&nbsp; RW &nbsp; {{ $slKtpRW }} &nbsp;&nbsp;&nbsp; Kode Pos &nbsp; {{ $slKtpPos }}</div>
  @if(count($slKtpLeftovers))
    <div class="other"><strong>Keterangan Arsip Tambahan:</strong>
      @foreach($slKtpLeftovers as $extra)
      <div>{{ $extra['label'] }} : {{ $extra['value'] }}</div>
      @endforeach
    </div>
  @endif
  <table style="width:100%;border-collapse:collapse;"><tr><td style="width:68%;vertical-align:top;">
     <table class="boxes"><tr><td>Pas Photo (2 × 3)</td><td>Cap Jempol</td><td>Spesimen Tanda Tangan</td></tr></table>
   </td><td style="width:32%;text-align:center;vertical-align:top;font-size:8.5pt;">Kediri, {{ $tanggal }}<br>Pemohon<br><br><br><strong>{{ $slKtpNama }}</strong></td></tr></table>
  <table class="sign"><tr><td>Ket. Cap Jempol/Tanda Tangan,</td><td>Mengetahui,</td></tr>
   <tr><td>CAMAT {{ $kecName }}</td><td>{{ $upper($officialTitle) }}</td></tr>
   <tr><td class="sign-gap"></td><td></td></tr>
   <tr><td><span class="signer">{{ $namaCamatArsip !== '-' ? $namaCamatArsip : '.........................' }}</span><br>@if($nipCamatArsip !== '-')NIP. {{ $nipCamatArsip }}@endif</td>
      <td><span class="signer">{{ $officialName }}</span><br>@if($nipLurahArsip !== '-')NIP. {{ $nipLurahArsip }}@endif</td></tr>
  </table>
</div>
<div class="archive-footer"><strong>REKONSTRUKSI SURAT LAMA</strong> — Pas foto, sidik jari dan tanda tangan asli tidak tersedia dalam arsip esuket_lama.</div>
