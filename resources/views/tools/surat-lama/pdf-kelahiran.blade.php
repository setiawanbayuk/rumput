{{-- KHUSUS surat_kelahiran. Formulir F-2.01 mengikuti surat_kelahiran.pdf.
     Label/isi tetap dari SuratLamaPdfBuilder, tanpa query atau perubahan data. --}}
<style>
.sl-birth {width:100%;font-family:Arial,Helvetica,sans-serif;color:#111;font-size:8.2pt;line-height:1.07;}
.sl-birth .code {float:right;border:1pt solid #333;padding:1mm 3mm;font-size:9.4pt;font-weight:bold;}
.sl-birth .head {clear:both;border-collapse:collapse;width:100%;margin-top:5.2mm;}
.sl-birth .head td {border:0;vertical-align:top;padding:0;font-size:8pt;}
.sl-birth .head .left,.sl-birth .head .right {width:50%;}
.sl-birth .head-inner {width:100%;border-collapse:collapse;}
.sl-birth .head-inner td {padding:.15mm 0;}
.sl-birth .head-inner .key {width:44%;}.sl-birth .head-inner .sep {width:3%;}
.sl-birth .titles {text-align:center;margin:2mm 0;}
.sl-birth .titles strong {display:block;text-decoration:underline;font-size:10.7pt;}
.sl-birth .titles span {display:block;font-size:9pt;}
.sl-birth .basic {width:100%;border-collapse:collapse;margin-bottom:1.4mm;}
.sl-birth .basic td {padding:0;vertical-align:top;border:0;font-size:8pt;}
.sl-birth .basic .label {width:31%;}.sl-birth .basic .sep {width:3%;}
.sl-birth .form {border-collapse:collapse;width:100%;table-layout:fixed;}
.sl-birth .part {border:.65pt solid #333; padding:.7mm 1.5mm;vertical-align:top;page-break-inside:avoid;}
.sl-birth .part-title {font-weight:bold;font-size:8.8pt;margin:0 0 .6mm;}
.sl-birth .fields {width:100%;border-collapse:collapse;table-layout:fixed;}
.sl-birth .fields td {border:0;padding:.08mm .15mm;font-size:7.8pt;line-height:1.12;vertical-align:top;overflow-wrap:break-word;word-wrap:break-word;}
.sl-birth .fields .no {width:5%;}.sl-birth .fields .key {width:29%;}.sl-birth .fields .sep {width:2.5%;}.sl-birth .fields .val {width:63.5%;}
.sl-birth .sign {width:100%;border-collapse:collapse;page-break-inside:avoid;margin-top:4mm;}
.sl-birth .sign td {width:50%;border:0;padding:0;text-align:center;vertical-align:top;font-size:8.5pt;}
.sl-birth .gap {height:17mm;}.sl-birth .name {font-weight:bold;text-decoration:underline;}
.sl-birth .additional-title {font-size:8pt;font-weight:bold; margin-top:1.4mm;}
@page {margin:10mm 10mm 17mm 10mm;}
</style>
@php
 $slBirthKK = $slTake('Nomor Kartu Keluarga');
 $slBirthHead = $slTake(['Nama Kepala Keluarga']);
 $slBaby = [
  ['Nama', $slTake('Nama Bayi')],
  ['Jenis Kelamin', $slTake('Jenis Kelamin Bayi')],
  ['Tempat dilahirkan', $slTake('Tempat Dilahirkan')],
  ['Tempat Kelahiran', $slTake('Tempat Kelahiran')],
  ['Hari dan Tanggal lahir', trim($slTake('Hari Lahir').' , '.$slTake('Tanggal Lahir'), ', -')],
  ['Pukul', $slTake('Pukul')],
  ['Jenis Kelahiran', $slTake('Jenis Kelahiran')],
  ['Kelahiran ke', $slTake('Kelahiran Ke')],
  ['Penolong Kelahiran', $slTake('Penolong')],
  ['Berat bayi', $slTake('Berat')],
  ['Panjang bayi', $slTake('Panjang')],
 ];
 $slPersonParts = [
  ['name'=>'IBU','suffix'=>'ibu','short'=>'i'],
  ['name'=>'AYAH','suffix'=>'ayah','short'=>'a'],
  ['name'=>'PELAPOR','suffix'=>'pelapor','short'=>'p'],
  ['name'=>'SAKSI 1','suffix'=>'saksi1','short'=>'s1'],
  ['name'=>'SAKSI 2','suffix'=>'saksi2','short'=>'s2'],
 ];
 $slBirthPeople = [];
 foreach ($slPersonParts as $part) {
    $suffix = $part['suffix']; $short = $part['short'];
    $personNik = $suffix === 'saksi1' ? 'NIK Saksi 1'
        : ($suffix === 'saksi2' ? 'NIK Saksi 2' : 'NIK ' . ucfirst($suffix));
    $personGender = $slTake(['Jenkel ' . strtoupper($short), 'Jenis Kelamin ' . ucfirst($suffix)], 'child');
    $personAddress = $slTake(['Alamat ' . ucfirst($suffix), 'Alamat ' . strtoupper($short)], 'child');
    $regionNames = [
        $slTake(['Desa ' . ucfirst($suffix), 'Desa ' . strtoupper($short)], 'child'),
        $slTake(['Kec ' . ucfirst($suffix), 'Kec ' . strtoupper($short)], 'child'),
        $slTake(['Kab ' . ucfirst($suffix), 'Kab ' . strtoupper($short)], 'child'),
        $slTake(['Prop ' . ucfirst($suffix), 'Prop ' . strtoupper($short)], 'child'),
    ];
    $regionNames = array_values(array_filter($regionNames, static fn ($v) => $v !== '-'));
    if ($regionNames !== []) {
        $personAddress = ($personAddress !== '-' ? $personAddress . ', ' : '') . implode(', ', $regionNames);
    }
    $entries = [
      ['NIK', $slTake([$personNik])],
      ['Nama Lengkap', $slTake(['Nama ' . ucfirst($suffix),'Nama ' . strtoupper($short)], 'child')],
      ['Tanggal Lahir/Umur', $slTake(['Lahir ' . ucfirst($suffix), 'Umur ' . strtoupper($short), 'Umur ' . ucfirst($suffix)], 'child')],
    ];
    if ($personGender !== '-') $entries[] = ['Jenis Kelamin', $personGender];
    $entries[] = ['Pekerjaan', $slTake(['Pekerjaan ' . ucfirst($suffix), 'Pekerjaan ' . strtoupper($short)], 'child')];
    $entries[] = ['Alamat', $personAddress];
    if ($suffix === 'ibu' || $suffix === 'ayah') {
      $entries[] = ['Kewarganegaraan', $slTake(['Kwrg ' . ucfirst($suffix)])];
    }
    $slBirthPeople[] = ['name'=>$part['name'], 'rows'=>$entries];
 }
 $slBirthOther = $slRemaining();
 $slBirthChildOther = $slRemaining('child');
@endphp
<div class="sl-birth">
  <div class="code">Kode : F-2.01</div>
  <table class="head"><tr><td class="left">
   <table class="head-inner">
    <tr><td class="key">Pemerintah Desa/Kelurahan</td><td class="sep">:</td><td>{{ $kelurahan }}</td></tr>
    <tr><td>Kecamatan</td><td>:</td><td>{{ $kecamatan }}</td></tr>
    <tr><td>Kabupaten/Kota</td><td>:</td><td>Kediri</td></tr>
    <tr><td>Kode Wilayah</td><td>:</td><td>{{ $kodeWilayah }}</td></tr>
   </table>
   </td><td class="right"><table class="head-inner">
    <tr><td style="width:14%">Ket.</td><td>Lembar 1 : UPTD / Instansi Pelaksana</td></tr>
    <tr><td></td><td>Lembar 2 : Untuk yang bersangkutan</td></tr>
    <tr><td></td><td>Lembar 3 : Desa / Kelurahan</td></tr>
    <tr><td></td><td>Lembar 4 : Kecamatan</td></tr>
   </table></td></tr></table>
  <div class="titles"><strong>SURAT KETERANGAN KELAHIRAN</strong><span>No : {{ $nomor }}</span></div>
  <table class="basic"><tr><td class="label">Nama Kepala Keluarga</td><td class="sep">:</td><td>{{ $slBirthHead }}</td></tr>
    <tr><td>Nomor Kartu Keluarga</td><td>:</td><td>{{ $slBirthKK }}</td></tr></table>
  <table class="form"><tbody>
    <tr><td class="part"><div class="part-title">BAYI / ANAK</div><table class="fields">
     @foreach($slBaby as $info)
      <tr><td class="no">{{ $loop->iteration }}.</td><td class="key">{{ $info[0] }}</td><td class="sep">:</td><td class="val">{{ $info[1] }}</td></tr>
     @endforeach
    </table></td></tr>
    @foreach($slBirthPeople as $person)
    <tr><td class="part"><div class="part-title">{{ $person['name'] }}</div><table class="fields">
      @foreach($person['rows'] as $info)
       <tr><td class="no">{{ $loop->iteration }}.</td><td class="key">{{ $info[0] }}</td><td class="sep">:</td><td class="val">{{ $info[1] }}</td></tr>
      @endforeach
    </table></td></tr>
    @endforeach
    @if(count($slBirthOther) || count($slBirthChildOther))
    <tr><td class="part"><div class="part-title">KETERANGAN ARSIP LAINNYA</div><table class="fields">
      @foreach(array_merge($slBirthOther,$slBirthChildOther) as $item)
      <tr><td class="no"></td><td class="key">{{ $item['label'] }}</td><td class="sep">:</td><td class="val">{{ $item['value'] }}</td></tr>
      @endforeach
    </table></td></tr>
    @endif
  </tbody></table>
  <table class="sign"><tr><td>Mengetahui,<br>{{ $upper($officialTitle) }}</td><td>Kediri, {{ $tanggal }}<br>Pelapor</td></tr>
     <tr><td class="gap"></td><td></td></tr>
     <tr><td><span class="name">{{ $officialName }}</span><br>@if($nipLurahArsip !== '-')NIP. {{ $nipLurahArsip }}@endif</td>
       <td><span class="name">{{ $slTake(['Nama P','Nama Pelapor'], 'child') !== '-' ? $slTake(['Nama P','Nama Pelapor'], 'child') : $pemohonName }}</span></td></tr>
  </table>
</div>
<div class="archive-footer"><strong>REKONSTRUKSI SURAT LAMA</strong> — Berdasarkan database esuket_lama; bukan PDF/tanda tangan asli atau TTE.</div>
