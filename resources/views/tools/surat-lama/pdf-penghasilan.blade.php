{{-- KHUSUS surat_penghasilan. Model surat mengikuti surat_penghasilan.pdf.
     Tidak mengubah data, nomor, sumber pejabat atau PDF surat jenis lain. --}}
<style>
.sl-income {font-family: Arial, Helvetica, sans-serif; font-size:9.7pt; line-height:1.25; color:#111;}
.sl-income .masthead {margin-bottom:4.6mm; border-bottom:2px solid #333;}
.sl-income .agency .city,.sl-income .agency .district {font-size:12.8pt;}
.sl-income .agency .village {font-size:13.5pt;}
.sl-income .letter-content {margin:0 6mm 0 11mm;}
.sl-income .document-number {margin-bottom:8mm;}
.sl-income .intro {margin:4mm 0 1.5mm 5mm;}
.sl-income .income-lines {width:100%; border:0; border-collapse:collapse; table-layout:fixed; margin-left:8mm; width:calc(100% - 8mm);}
.sl-income .income-lines td {border:0; background:transparent; padding:.45mm .2mm; font-size:9.6pt; vertical-align:top; overflow-wrap:break-word; word-wrap:break-word;}
.sl-income .income-lines .ind {width:6%;}
.sl-income .income-lines .lbl {width:35%;}
.sl-income .income-lines .sep {width:3%;}
.sl-income .income-lines .val {width:56%;}
.sl-income .bodypart {margin-top:5mm;}
.sl-income .income-last {margin:5mm 0 5mm;}
.sl-income .income-sign {page-break-inside:avoid; width:100%; border-collapse:collapse; margin-top:7mm;}
.sl-income .income-sign td {border:0; width:50%; text-align:center; vertical-align:top; font-size:9.5pt;}
.sl-income .income-space {height:23mm;}
.sl-income .income-official {text-decoration:underline; font-weight:bold;}
.sl-income .secondary-data {font-size:8.7pt; margin-top:5mm;}
.sl-income .secondary-data .info-title {font-weight:bold;}
</style>
@php
    $slIncomeIdentity = [
       ['Nama Lengkap', $slTake(['Nama', 'Nama Lengkap'])],
       ['NIK', $slTake('NIK')],
       ['Tempat / Tanggal Lahir', trim($slTake(['Tempat Lahir'], 'main', 'Identitas Pemohon') . ', ' . $slTake(['Tanggal Lahir'], 'main', 'Identitas Pemohon'), ', -')],
       ['Jenis Kelamin', $slTake(['Jenis Kelamin', 'Jenkel'])],
       ['Status Perkawinan', $slTake(['Status Perkawinan','Status'])],
       ['Agama', $slTake('Agama')],
       ['Pekerjaan', $slTake('Pekerjaan')],
       ['Pendidikan Terakhir', $slTake(['Pendidikan Terakhir','Pendidikan'])],
       ['Alamat Tempat Tinggal', $slTake(['Alamat','Alamat P'])],
    ];
    $slIncomeAmount = $slTake(['Rupiah']);
    $slIncomeWords = $slTake(['Terbilang']);
    $slIncomeReason = $slTake(['Untuk / Peruntukan','Peruntukan']);
    $slIncomeGiven = $slTake(['Nama1','Kepada']);
    $slIncomeRecipientDob = trim($slTake(['Tempat Lahir'], 'main', 'Keterangan Arsip Lainnya') . ', ' . $slTake(['Tanggal Lahir'], 'main', 'Keterangan Arsip Lainnya'), ', -');
    $slIncomeClass = $slTake(['Kelas']);
    $slIncomeRecipientGender = $slTake(['Jenkel1']);
    $slIncomeRecipientAddress = $slTake(['Alamat1']);
    $slIncomeSchool = $slTake(['Pend Pada','Nama Sekolah']);
    $slIncomeRelationship = $slTake(['Hubungan']);
    $slIncomeDescription = $slTake('Keterangan');
    if ($slIncomeDescription === '-') {
        $slIncomeDescription = ($slIncomeAmount !== '-' || $slIncomeWords !== '-')
            ? 'Adalah benar-benar mempunyai penghasilan perbulan sebesar '
                . ($slIncomeAmount !== '-' ? 'Rp' . $slIncomeAmount : 'nilai yang tercatat dalam arsip')
                . ($slIncomeWords !== '-' ? ' (' . $slIncomeWords . ')' : '')
            : '-';
    }
    $slIncomeExtra = $slRemaining();
@endphp
<div class="sl-income">
    <table class="masthead"><tr>
      <td class="emblem">@if($logoDataUri !== '')<img src="{{ $logoDataUri }}" alt="Lambang Kota Kediri">@endif</td>
      <td class="agency"><div class="city">PEMERINTAH KOTA KEDIRI</div>
        @if($kecName !== '-')<div class="district">KECAMATAN {{ $kecName }}</div>@endif
        @if($kelName !== '-')<div class="village">KELURAHAN {{ $kelName }}</div>@endif
        <div class="contact">{{ $addressLine }}</div></td>
    </tr></table>
    <div class="document-title">{{ $upper($displayTitle) }}</div>
    <div class="document-number">Nomor : {{ $nomor }}</div>
    <div class="letter-content">
      <p style="margin:0 0 1mm">1. &nbsp;Yang bertanda tangan dibawah ini :</p>
      <table class="income-lines" style="margin-bottom:3mm">
        <tr><td class="ind"></td><td class="lbl">Nama</td><td class="sep">:</td><td class="val">{{ $officialName }}</td></tr>
        <tr><td></td><td>Jabatan</td><td>:</td><td>{{ $officialTitle }}</td></tr>
      </table>
      <p class="intro">Dengan ini menerangkan atas pernyataan yang bersangkutan bahwa :</p>
      <table class="income-lines">
      @foreach($slIncomeIdentity as $info)
        <tr><td class="ind">{{ chr(97+$loop->index) }}.</td><td class="lbl">{{ $info[0] }}</td><td class="sep">:</td><td class="val">{{ $info[1] }}</td></tr>
      @endforeach
        <tr><td class="ind">j.</td><td class="lbl">Keterangan</td><td class="sep">:</td><td class="val">{{ $slIncomeDescription }}</td></tr>
      </table>
      <div class="bodypart">2. &nbsp;Surat Keterangan Kelurahan ini diberikan :</div>
      <table class="income-lines">
       <tr><td class="ind">a.</td><td class="lbl">Kepada</td><td class="sep">:</td><td class="val">{{ $slIncomeGiven }}</td></tr>
       <tr><td></td><td>Tempat / Tanggal Lahir</td><td>:</td><td>{{ $slIncomeRecipientDob }}</td></tr>
       <tr><td></td><td>Sekolah di</td><td>:</td><td>{{ $slIncomeSchool }}</td></tr>
       <tr><td></td><td>Kelas</td><td>:</td><td>{{ $slIncomeClass }}</td></tr>
       <tr><td></td><td>Jenis Kelamin</td><td>:</td><td>{{ $slIncomeRecipientGender }}</td></tr>
       <tr><td></td><td>Alamat Penerima</td><td>:</td><td>{{ $slIncomeRecipientAddress }}</td></tr>
       <tr><td></td><td>Status Keluarga</td><td>:</td><td>{{ $slIncomeRelationship }}</td></tr>
       <tr><td class="ind">b.</td><td class="lbl">Untuk</td><td class="sep">:</td><td class="val">{{ $slIncomeReason }}</td></tr>
      </table>
      <p class="income-last">3. &nbsp;Demikian Surat Ini Dibuat Sebagai Data Surat Lama Untuk Keperluan Arsip.</p>
      @if(count($slIncomeExtra))
        <div class="secondary-data"><div class="info-title">Keterangan Arsip Lainnya</div>
          <table class="income-lines">
          @foreach($slIncomeExtra as $extra)
            <tr><td></td><td>{{ $extra['label'] }}</td><td>:</td><td>{{ $extra['value'] }}</td></tr>
          @endforeach
          </table>
        </div>
      @endif
      <table class="income-sign"><tr><td></td><td>Kediri, {{ $tanggal }}</td></tr>
       <tr><td>Pemohon</td><td>Mengetahui,<br>{{ $upper($officialTitle) }}</td></tr>
       <tr><td class="income-space"></td><td></td></tr>
       <tr><td><strong><u>{{ $pemohonName }}</u></strong></td><td><span class="income-official">{{ $officialName }}</span><br>@if($nipLurahArsip !== '-')NIP. {{ $nipLurahArsip }}@endif</td></tr>
      </table>
    </div>
</div>
<div class="archive-footer"><strong>REKONSTRUKSI SURAT LAMA</strong> — Dokumen berdasarkan data arsip esuket_lama, bukan PDF/tanda tangan asli.</div>
