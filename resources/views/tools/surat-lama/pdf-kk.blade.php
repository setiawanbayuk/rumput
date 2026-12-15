{{-- KHUSUS surat_kk: mengikuti formulir F-1.16 dari Kartu Keluarga.pdf.
     Data dan sumber nama pejabat tidak diubah. --}}
<style>
.sl-kk {font-family:Arial,Helvetica,sans-serif;color:#111;font-size:8.7pt;line-height:1.17;}
.sl-kk .code {float:right; border:1pt solid #333; padding:1.2mm 5mm; font-size:10pt;font-weight:bold;}
.sl-kk .head {clear:both;text-align:center; margin:7mm 0 6mm;}
.sl-kk .head strong {display:block; font-size:11pt;}
.sl-kk .head span {display:block; font-size:9.6pt;}
.sl-kk .reg,.sl-kk .entry,.sl-kk .member {border-collapse:collapse;width:100%;table-layout:fixed;}
.sl-kk .reg td,.sl-kk .entry td {border:0;padding:.5mm .3mm;vertical-align:top;overflow-wrap:break-word;word-wrap:break-word;}
.sl-kk .reg {margin-bottom:6mm;}
.sl-kk .reg .l {width:30%;font-weight:bold;}
.sl-kk .reg .colon {width:3%;}
.sl-kk .reg .code-num {width:7%;}
.sl-kk .entry .no {width:5%;}
.sl-kk .entry .key {width:30%;}
.sl-kk .entry .colon {width:3%;}
.sl-kk .entry .value {width:62%;}
.sl-kk .part-title {font-weight:bold; margin:5mm 0 1.2mm; font-size:9.8pt;page-break-after:avoid;}
.sl-kk .member {font-size:8.4pt;}
.sl-kk .member th,.sl-kk .member td {border:.65pt solid #333;padding:1mm .8mm; text-align:left;word-wrap:break-word;overflow-wrap:break-word;vertical-align:top;}
.sl-kk .member th{text-align:center;}
.sl-kk .member .no {width:7%;text-align:center;}.sl-kk .member .nik {width:27%;}.sl-kk .member .nama {width:47%;}.sl-kk .member .shdk {width:19%;}
.sl-kk .extra {margin:3mm 0;font-size:8pt;}
.sl-kk .signatures {border-collapse:collapse;width:100%;margin-top:9mm;page-break-inside:avoid;}
.sl-kk .signatures td {width:33.333%;border:0;text-align:center;vertical-align:top;font-size:8.5pt;padding:.6mm;}
.sl-kk .sign-space {height:15mm;}.sl-kk .signer {font-weight:bold;text-decoration:underline;}
.sl-kk .submit {width:40%;margin-left:60%;margin-top:3mm;font-size:7.5pt;}
.sl-kk .submit div {margin:.4mm 0;}
@page {margin:12mm 12mm 18mm 12mm;}
</style>
@php
  $slKkProvince = $slTake(['No Prop','Provinsi']);
  $slKkCity = $slTake(['No Kab','Kabupaten']);
  $slKkDistrict = $slTake(['No Kec','Kecamatan']);
  $slKkVillage = $slTake('Kelurahan');
  $slKkName = $slTake('Nama Pemohon');
  $slKkNik = $slTake('NIK');
  $slKkHead = $slTake('Nama Kepala Keluarga Pemohon');
  $slKkNumber = $slTake(['Nomor KK Pemohon','No Kk Semula']);
  $slKkAddress = $slTake('Alamat P');
  $slKkRt = $slTake('Rt'); $slKkRw = $slTake('Rw');
  $slKkPost = $slTake('Kode Pos'); $slKkPhone = $slTake('Telepon');
  $slKkOldHead = $slTake('Nama Kepala Keluarga Lama');
  $slKkOldNumber = $slTake('Nomor KK Lama');
  $slKkOldAddress = $slTake('Alamat Kk Lama');
  $slKkOldRt = $slTake('Rt Kk Lama'); $slKkOldRw = $slTake('Rw Kk Lama');
  $slKkOldKel = $slTake('Kelurahan Kk Lama');
  $slKkOldKec = $slTake('Kecamatan Kk Lama');
  $slKkOldKab = $slTake('Kabupaten Kk Lama');
  $slKkOldProv = $slTake('Propinsi Kk Lama');
  $slKkOldPost = $slTake('Kode Pos Kk Lama');
  $slKkOldPhone = $slTake('Telepon Kk Lama');
  $slKkReason = $slTake('Alasan');
  $slKkLeftovers = $slRemaining();
@endphp
<div class="sl-kk">
  <div class="code">F-1.16</div>
  <div class="head"><strong>FORMULIR PERMOHONAN KARTU KELUARGA KK BARU WARGA NEGARA INDONESIA</strong><span>Nomor Register : {{ $nomor }}</span></div>
  <table class="reg">
   <tr><td class="l">PEMERINTAH PROVINSI</td><td class="colon">:</td><td class="code-num">{{ $slKkProvince !== '-' ? $slKkProvince : '35' }}</td><td>JAWA TIMUR</td></tr>
   <tr><td class="l">PEMERINTAH KOTA</td><td>:</td><td>{{ $slKkCity !== '-' ? $slKkCity : '71' }}</td><td>KOTA KEDIRI</td></tr>
   <tr><td class="l">KECAMATAN</td><td>:</td><td>{{ $slKkDistrict }}</td><td>{{ $kecName }}</td></tr>
   <tr><td class="l">KELURAHAN</td><td>:</td><td>{{ $kodeInstansi }}</td><td>{{ $kelName }}</td></tr>
  </table>
  <table class="entry">
    @foreach([
     ['Nama Lengkap Pemohon',$slKkName],['NIK Pemohon',$slKkNik],
     ['Nama Kepala Keluarga',$slKkHead],['No KK',$slKkNumber],
     ['Alamat Pemohon',trim($slKkAddress.'  RT : '.$slKkRt.'  RW : '.$slKkRw.'  Kel. '.$kelurahan.'  Kec. '.$kecamatan)],
     ['Nama Kepala Keluarga Lama',$slKkOldHead],['No KK Lama',$slKkOldNumber],
     ['Alamat Keluarga Lama',trim($slKkOldAddress.'  RT : '.$slKkOldRt.'  RW : '.$slKkOldRw.'  Kel. '.$slKkOldKel.'  Kec. '.$slKkOldKec.'  '.$slKkOldKab.'  '.$slKkOldProv)],
     ['Alasan Permohonan',$slKkReason],['Jumlah Anggota Keluarga',count($childSections) ?: '-']
    ] as $f)
    <tr><td class="no">{{ $loop->iteration }}.</td><td class="key">{{ $f[0] }}</td><td class="colon">:</td><td class="value">{{ $f[1] }}</td></tr>
    @endforeach
  </table>
  <div class="part-title">DAFTAR ANGGOTA KELUARGA PEMOHON</div>
  <table class="member">
    <thead><tr><th class="no">NO</th><th class="nik">NIK</th><th class="nama">NAMA LENGKAP</th><th class="shdk">SHDK</th></tr></thead>
    <tbody>
      @forelse($childSections as $member)
       @php
         $slMember = [];
         foreach (($member['rows'] ?? []) as $r) $slMember[$slNormalize($r['label'])] = $r['value'];
       @endphp
       <tr><td class="no">{{ $loop->iteration }}</td><td>{{ $slMember['nik'] ?? '-' }}</td><td>{{ $slMember['nama'] ?? $slMember['nama lengkap'] ?? '-' }}</td><td>{{ $slMember['shdk'] ?? '-' }}</td></tr>
      @empty
       <tr><td class="no">-</td><td>-</td><td>Data anggota keluarga belum tersedia dalam arsip</td><td>-</td></tr>
      @endforelse
    </tbody>
  </table>
  @if(count($slKkLeftovers))
  <div class="extra"><strong>Data lain yang tercatat dalam arsip:</strong>
   <table class="entry">
    @foreach($slKkLeftovers as $extra)
      <tr><td class="no"></td><td class="key">{{ $extra['label'] }}</td><td class="colon">:</td><td class="value">{{ $extra['value'] }}</td></tr>
    @endforeach
   </table>
  </div>
  @endif
  <table class="signatures"><tr><td></td><td>Mengetahui</td><td>Kediri, {{ $tanggal }}</td></tr>
   <tr><td>CAMAT {{ $kecName }}</td><td>{{ $upper($officialTitle) }}</td><td>Pemohon</td></tr>
   <tr><td class="sign-space"></td><td></td><td></td></tr>
   <tr><td><span class="signer">{{ $namaCamatArsip !== '-' ? $namaCamatArsip : '........................' }}</span><br>@if($nipCamatArsip !== '-')NIP. {{ $nipCamatArsip }}@endif</td>
    <td><span class="signer">{{ $officialName }}</span><br>@if($nipLurahArsip !== '-')NIP. {{ $nipLurahArsip }}@endif</td>
    <td><span class="signer">{{ $pemohonName }}</span></td></tr>
  </table>
  <div class="submit"><div>Tanggal Pemasukan Data</div><div>Tgl. ( ____ ) &nbsp; Bln. ( ____ ) &nbsp; Thn. ( ____ )</div><div>Paraf Petugas &nbsp; ( __________________ )</div></div>
</div>
<div class="archive-footer"><strong>REKONSTRUKSI SURAT LAMA</strong> — Formulir dari data esuket_lama; tanda tangan asli tidak tersedia.</div>
