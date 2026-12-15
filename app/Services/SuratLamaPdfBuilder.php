<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Presentasi arsip historis sebagai PDF (REKONSTRUKSI, bukan dokumen TTE).
 * Tidak memiliki dependency model pengajuan, nomor registrasi, maupun layanan BSrE.
 * Field tak dikenal tetap tersedia pada bagian rincian arsip, bukan dibuang.
 */
final class SuratLamaPdfBuilder
{
    private const TECHNICAL = [
        'id', 'id_skck', 'id_instansi', 'id_kel', 'id_log', 'key', 'id_ttd_kel',
        'id_ttd_kec', 'id_ttdk_kec', 'ttd_pejabat_kel', 'ttd_pejabat_kec',
        'status_kel', 'status_kec', 'status_kelurahan', 'status_kecamatan', 'status_dis',
        'nobarcode', 'barcode', 'gambar', 'pesan', 'revisi', 'validator',
        'file_ttd', 'tanda_tangan', 'id_surat_kelahiran', 'id_surat_kematian',
        'id_borokerja', 'id_d', 'id_p',
    ];

    private const LABELS = [
        'nik' => 'NIK', 'nik_pemohon' => 'NIK Pemohon', 'nik_jenazah' => 'NIK Jenazah',
        'nik_ibu' => 'NIK Ibu', 'nik_ayah' => 'NIK Ayah', 'nik_pelapor' => 'NIK Pelapor',
        'nik_saksi1' => 'NIK Saksi 1', 'nik_saksi2' => 'NIK Saksi 2',
        'nik_anak' => 'NIK Anak', 'nm_anak' => 'Nama Anak', 'nama_lgkp' => 'Nama Lengkap',
        'nama' => 'Nama', 'nm_pemohon' => 'Nama Pemohon', 'nama_kk' => 'Nama Kepala Keluarga',
        'nama_jenazah' => 'Nama Jenazah', 'nama_bayi' => 'Nama Bayi',
        'no_kk' => 'Nomor Kartu Keluarga', 'no_kk_asal' => 'Nomor KK Asal',
        'tgl_surat' => 'Tanggal Surat', 'tgl_surat_kec' => 'Tanggal Surat Kecamatan',
        'tgl_register' => 'Tanggal Registrasi', 'tgl_kematian' => 'Tanggal Kematian',
        'tanggal_lahir' => 'Tanggal Lahir', 'tgl_lahir' => 'Tanggal Lahir',
        'lahir_jenazah' => 'Tanggal Lahir Jenazah', 'tmplhr_jenazah' => 'Tempat Lahir Jenazah',
        'tmp_lahir' => 'Tempat Lahir', 'tempat_lahir' => 'Tempat Lahir',
        'kelamin' => 'Jenis Kelamin', 'jenkel' => 'Jenis Kelamin',
        'jenis_kelamin_bayi' => 'Jenis Kelamin Bayi',
        'pekerjaan' => 'Pekerjaan', 'agama' => 'Agama',
        'pendidikan' => 'Pendidikan Terakhir', 'status' => 'Status Perkawinan',
        'peruntukan' => 'Untuk / Peruntukan', 'peruntukan_lain' => 'Rincian Peruntukan',
        'peruntukan_lainnya' => 'Rincian Peruntukan', 'kepada' => 'Kepada',
        'keterangan' => 'Keterangan', 'kategori' => 'Kategori', 'jenis_sktm' => 'Jenis SKTM',
        'nama_usaha' => 'Nama Usaha', 'alamat_usaha' => 'Alamat Usaha',
        'nourut_surat_kel' => 'Nomor Urut Surat Kelurahan',
        'nourut_surat_kec' => 'Nomor Urut Surat Kecamatan',
        'kd_jenis_surat_kel' => 'Kode Jenis Surat Kelurahan',
        'kd_jenis_surat_kec' => 'Kode Jenis Surat Kecamatan',
        'nm_sekolah' => 'Nama Sekolah', 'alamat_sekolah' => 'Alamat Sekolah',
        'nama_kk_lama' => 'Nama Kepala Keluarga Lama', 'no_kk_lama' => 'Nomor KK Lama',
        'nama_kk_pemohon' => 'Nama Kepala Keluarga Pemohon',
        'no_kk_pemohon' => 'Nomor KK Pemohon',
        'yg_menerangkan' => 'Yang Menerangkan', 'sebab' => 'Sebab Kematian',
        'pukul' => 'Pukul', 'anak_ke' => 'Anak Ke', 'id_jenissurat' => 'Jenis Surat', 'no_prop' => 'Provinsi', 'no_kab' => 'Kabupaten/Kota', 'no_kec' => 'Kecamatan',
    ];

    /**
     * Master kode pada database ARSIP (bukan tabel pada database esuket aktif).
     * Diakses melalui koneksi mysql_lama hanya dengan SELECT.
     */
    private const CONNECTION = 'mysql_lama';
    private const REFERENCES = [
        'pendidikan' => ['setup_pendidikan', 'id', 'nama'],
        'pekerjaan' => ['setup_pekerjaan', 'jenis_pkrjn', 'pekerjaan'],
        'agama' => ['agama', 'id', 'agama'],
        'kelamin' => ['setup_kelamin', 'jenis_klmin', 'klmin'],
        'status' => ['setup_kawin', 'stat_kwn', 'status'],
        'id_jenissurat' => ['jenis_surat', 'id_jenissurat', 'nama_surat'],
        'no_prop' => ['setup_prop', 'no_prop', 'nama_prop'],
        'no_kab' => ['setup_kab', 'no_kab', 'nama_kab'],
        'no_kec' => ['setup_kec', 'no_kec', 'nama_kec'],
    ];

    /** setup_kawin dalam backup 15 Des 2026 tidak mempunyai baris. */
    private const STATUS_PERKAWINAN_STANDAR = [
        1 => 'BELUM KAWIN', 2 => 'KAWIN',
        3 => 'CERAI HIDUP', 4 => 'CERAI MATI',
    ];

    /**
     * Kode pilihan historis, hanya berlaku untuk jenis surat yang diminta.
     * Berdasarkan komentar skema arsip, formulir F-2.29 / F-1.06 / F-1.37,
     * dan distribusi kolom arsip 15-12-2026. Tidak dipakai untuk surat lain.
     */
    private const ARCHIVE_ENUMS = [
        'surat_domisili' => [
            'jenis_domisili' => [1 => 'Perorangan', 2 => 'Perusahaan'],
        ],
        'surat_kelahiran' => [
            'tempat_dilahirkan' => [1 => 'Rumah Sakit / Rumah Bersalin', 2 => 'Puskesmas', 3 => 'Polindes', 4 => 'Rumah', 5 => 'Lainnya'],
            'jenis_kelahiran' => [1 => 'Tunggal', 2 => 'Kembar 2', 3 => 'Kembar 3', 4 => 'Kembar 4', 5 => 'Lainnya'],
            'penolong' => [1 => 'Dokter', 2 => 'Bidan / Perawat', 3 => 'Dukun', 4 => 'Lainnya'],
            'hari_lahir' => [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'],
            'kwrg_ibu' => [1 => 'WNI', 2 => 'WNA'],
            'kwrg_ayah' => [1 => 'WNI', 2 => 'WNA'],
        ],
        'surat_kematian' => [
            'sebab_id' => [1 => 'Sakit biasa / Tua', 2 => 'Wabah Penyakit', 3 => 'Kecelakaan', 4 => 'Kriminalitas', 5 => 'Bunuh Diri', 6 => 'Lainnya'],
            'yg_menerangkan_id' => [1 => 'Dokter', 2 => 'Tenaga Kesehatan', 3 => 'Kepolisian', 4 => 'Keluarga'],
        ],
        'surat_kk' => [
            // Struktur surat_kk menyimpan data KK lama dan KK tempat menumpang (F-1.06 B).
            'alasan' => [1 => 'Kartu Keluarga dibawa pindah oleh Kepala Keluarga', 2 => 'Pindah tempat tinggal namun tidak membawa Kartu Keluarga', 3 => 'Pindah tempat tinggal'],
        ],
        'surat_pindah' => [
            'alasan_pindah' => [1 => 'Pekerjaan', 2 => 'Pendidikan', 3 => 'Keamanan', 4 => 'Kesehatan', 5 => 'Perumahan', 6 => 'Keluarga', 7 => 'Lainnya'],
            'jenis_pindah' => [1 => 'Pindah Datang', 2 => 'Pindah Pergi'],
            'jns_kepindahan' => [1 => 'Kepala Keluarga', 2 => 'Kepala Keluarga dan Seluruh Anggota Keluarga', 3 => 'Kepala Keluarga dan Sebagian Anggota Keluarga', 4 => 'Anggota Keluarga'],
            'status_kk_tdk_pindah' => [1 => 'Numpang KK', 2 => 'Membuat KK Baru', 3 => 'Nomor KK Tetap'],
            'status_kk_pindah' => [1 => 'Numpang KK', 2 => 'Membuat KK Baru', 3 => 'Nomor KK Tetap'],
        ],
        'surat_sktm' => [
            // 2 memiliki nm_anak/sekolah pada >97% data, 3 dominan Jamkesda.
            'jenis_sktm' => [1 => 'Umum / Perorangan', 2 => 'Pendidikan / Sekolah', 3 => 'Kesehatan / Jamkesda'],
        ],
    ];

    /** Cache per request builder supaya satu master hanya di-SELECT satu kali. */
    private array $referenceCache = [];

    /** Urutan dan kelompok field surat, tetap hanya memakai data dari tabel arsip. */
    private const GROUPS = [
        'surat_blmnikah' => [
            'Identitas Pemohon' => ['nik','nama','kelamin','tmp_lahir','tgl_lahir','agama','pekerjaan','status','pendidikan','alamat','kebangsaan'],
            'Keterangan Surat' => ['peruntukan','alasan','kepada','no_surat_kesehatan','no_elsimil'],
        ],
        'surat_borokerja' => [
            'Identitas Pemohon' => ['nik_pemohon','nama','kelamin','tmp_lahir','tgl_lahir','agama','pekerjaan','status','alamat'],
            'Keterangan Boro Kerja' => ['peruntukan','desa','kecamatan','kabupaten','provinsi','tgl_awal','tgl_akhir'],
        ],
        'surat_domisili' => [
            'Identitas Pemohon / Penanggung Jawab' => ['nik','nama','jenkel','tempat_lahir','tanggal_lahir','pekerjaan','agama','alamat'],
            'Keterangan Domisili' => ['jenis_domisili','nm_tempat','status_bangunan','peruntukan_bangunan','jenis_usaha','penanggung_jawab','alamat_perusahaan','akta_pendirian','tgl_berlaku','jumlah_karyawan','peruntukan','kepada'],
        ],
        'surat_domisiliperorangan' => [
            'Identitas Pemohon' => ['nik'],
            'Keterangan Domisili' => ['keterangan','peruntukan','kepada'],
        ],
        'surat_kelahiran' => [
            'Data Bayi' => ['nama_bayi','jenis_kelamin_bayi','tempat_dilahirkan','tempat_kelahiran','hari_lahir','tanggal_lahir','pukul','jenis_kelahiran','kelahiran_ke','penolong','berat','panjang'],
            'Data Keluarga dan Pelapor' => ['no_kk','nik_ibu','nik_ayah','nik_pelapor','nik_saksi1','nik_saksi2'],
        ],
        'surat_kematian' => [
            'Kepala Keluarga' => ['nama_kk','no_kk'],
            'JENAZAH' => ['nik_jenazah','nama_jenazah','kelamin_jenazah','lahir_jenazah','tmplhr_jenazah','umur','agama_jenazah','pekerjaan_jenazah','alamat_jenazah','rt_jenazah','rw_jenazah','kel_jenazah','kec_jenazah','prop_jenazah','anak_ke'],
            'Keterangan Kematian' => ['tgl_kematian','pukul','sebab','tempat_kematian','yg_menerangkan'],
        ],
        'surat_keterangan' => [
            'Identitas Pemohon' => ['nik','nama','jenkel','tempat_lahir','tanggal_lahir','agama','status','pekerjaan','pendidikan','alamat'],
            'Keterangan Surat' => ['peruntukan','keterangan','kepada','kepada_p','cerai','id_jenissurat'],
        ],
        'surat_kk' => [
            'Identitas Pemohon' => ['nik','nm_pemohon','kelamin_p','tmp_lahir_p','tgl_lahir_p','alamat_p','rt','rw','kelurahan','kecamatan','kabupaten','propinsi'],
            'Permohonan Kartu Keluarga' => ['alasan','no_kk_semula','nama_kk_pemohon','no_kk_pemohon','no_kk_lama','nama_kk_lama','alamat_kk_lama'],
        ],
        'surat_kk1' => [
            'Identitas Pemohon' => ['nik','nm_pemohon','alamat_p','rt','rw','kelurahan','kecamatan','kabupaten','propinsi'],
            'Permohonan Kartu Keluarga' => ['alasan','no_kk_semula'],
        ],
        'surat_ktp' => [
            'Identitas Pemohon' => ['nik','nama_lgkp','no_kk','alamat','no_rt','no_rw','kode_pos'],
            'Permohonan KTP' => ['jenis_permohonan'],
        ],
        'surat_penghasilan' => [
            'Identitas Pemohon' => ['nik','nama','tmp_lahir','tgl_lahir','jenkel','alamat','pekerjaan','agama'],
            'Keterangan Penghasilan' => ['peruntukan','pend_pada','kelas','hubungan','rupiah','terbilang','nama1','alamat1'],
        ],
        'surat_pernyataan' => [
            'Identitas Pemohon' => ['nik','nama','jenis_kelamin','tempat_lahir','tanggal_lahir','agama','pekerjaan','pendidikan','status','alamat','rt','rw','kelurahan','kecamatan'],
            'Isi Pernyataan' => ['keterangan','peruntukan'],
        ],
        'surat_pindah' => [
            'Identitas Pemohon' => ['nik_pemohon','nm_pemohon','no_kk_asal','nm_kk_asal'],
            'Alamat Asal' => ['alamat_asal','rt_asal','rw_asal','kel_asal','kec_asal','kab_asal','prop_asal'],
            'Alamat Tujuan' => ['alamat_tujuan','rt_tujuan','rw_tujuan','kel_tujuan','kec_tujuan','kab_tujuan','prop_tujuan'],
            'Keterangan Kepindahan' => ['alasan_pindah','ket_alasan_pindah','jenis_pindah','jns_kepindahan','status_kk_tdk_pindah','status_kk_pindah','tgl_datang'],
        ],
        'surat_skck' => [
            'Identitas Pemohon' => ['nik','nama','kelamin','tmp_lahir','tgl_lahir','agama','pekerjaan','status','alamat'],
            'Pengantar SKCK' => ['keterangan','peruntukan','peruntukan_lain'],
        ],
        'surat_sktm' => [
            'Identitas Pemohon' => ['nik','nama','kelamin','tmp_lahir','tgl_lahir','agama','pekerjaan','status','alamat'],
            'Keterangan Tidak Mampu' => ['jenis_sktm','kategori','peruntukan','peruntukan_lain','kepada'],
            'Pendidikan / Anak (jika ada)' => ['nik_anak','nm_anak','tmp_lahir_anak','tgl_lahir_anak','jenkel','hubungan','nm_sekolah','kelas','alamat_sekolah'],
        ],
        'surat_usaha' => [
            'Identitas Pemohon' => ['nik','nama','jenkel','tempat_lahir','tanggal_lahir','agama','pekerjaan','status','alamat'],
            'Keterangan Usaha' => ['nama_usaha','alamat_usaha','keterangan','peruntukan','kepada'],
        ],
        'surat_usaha_luar' => [
            'Identitas Pemohon' => ['nik','nama','jenkel','tempat_lahir','tanggal_lahir','agama','pekerjaan','status','alamat'],
            'Keterangan Usaha' => ['nama_usaha','alamat_usaha','keterangan','peruntukan','kepada'],
        ],
    ];

    private const CHILD_ROLES = [
        'surat_kematian_p' => [
            'AYAH' => 'a', 'IBU' => 'i', 'PELAPOR' => 'p', 'SAKSI 1' => 's1', 'SAKSI 2' => 's2',
        ],
    ];

    public function build(string $jenis, object $record, string $judul, string $nomor, array $kel, ?object $kec, array $children): array
    {
        $data = (array) $record;
        $this->referenceCache = [];
        // Tidak menulis atau mengubah kolom lama, hanya menyiapkan label PDF.
        [$kel, $kec] = $this->resolveArchiveRegion($data, $kel, $kec);
        if ($jenis === 'surat_pernyataan') {
            $data = $this->enrichPernyataanFromNik($data, $kel, $kec);
        }
        if ($jenis === 'surat_kematian') {
            foreach (['sebab' => 'sebab_id', 'yg_menerangkan' => 'yg_menerangkan_id'] as $label => $idField) {
                $current = $this->nonEmptyPart($data[$label] ?? null);
                $id = $this->nonEmptyPart($data[$idField] ?? null);
                if (($current === null || preg_match('/^\d{1,3}$/', $current) === 1)
                    && $id !== null) {
                    $data[$label] = $this->displayScopedValue($jenis, $idField, $id);
                }
                // Jangan tampilkan ID keterangan kematian sebagai field tambahan.
                unset($data[$idField]);
            }
        }
        $used = [];
        $sections = [];
        foreach (self::GROUPS[$jenis] ?? [] as $heading => $fields) {
            $rows = [];
            foreach ($fields as $field) {
                if (! array_key_exists($field, $data)) {
                    continue;
                }
                $used[$field] = true;
                $value = $this->displayScopedValue($jenis, $field, $data[$field]);
                // Dalam template utama data yang kosong ditampilkan sebagai '-'.
                $rows[] = ['label' => $jenis === 'surat_pernyataan' && in_array($field, ['rt','rw'], true) ? strtoupper($field) : $this->label($field), 'value' => $value];
            }
            if ($rows !== []) {
                $sections[] = ['title' => $heading, 'rows' => $rows];
            }
        }

        // Field yang tak dikenali dari dump tetap terbaca (tidak hilang dari arsip).
        $extra = [];
        foreach ($data as $field => $value) {
            if (isset($used[$field]) || $this->isTechnical((string) $field)) {
                continue;
            }
            if ($value === null || trim((string) $value) === '') {
                continue;
            }
            $extra[] = ['label' => $this->label((string) $field), 'value' => $this->displayScopedValue($jenis, (string) $field, $value)];
        }
        if ($extra !== []) {
            $sections[] = ['title' => 'Keterangan Arsip Lainnya', 'rows' => $extra];
        }

        $childSections = [];
        foreach ($children as $child) {
            foreach ($child['records'] as $row) {
                $values = (array) $row;
                $mapped = self::CHILD_ROLES[$child['table']] ?? null;
                if ($mapped !== null) {
                    foreach ($mapped as $label => $suffix) {
                        $fields = [
                            'nik_' . $suffix, 'nama_' . $suffix, 'jenkel_' . $suffix,
                            'lahir_' . $suffix, 'umur_' . $suffix, 'pekerjaan_' . $suffix,
                            'alamat_' . $suffix, 'desa_' . $suffix, 'kec_' . $suffix,
                            'kab_' . $suffix, 'prop_' . $suffix,
                        ];
                        $rows = $this->rowsFor($values, $fields);
                        if ($rows !== [] && $this->anyFilled($rows)) {
                            $childSections[] = ['title' => $label, 'rows' => $rows];
                        }
                    }
                } else {
                    $rows = [];
                    foreach ($values as $field => $value) {
                        if ($this->isTechnical((string) $field) || $value === null || trim((string) $value) === '') {
                            continue;
                        }
                        $rows[] = ['label' => $this->label((string) $field), 'value' => $this->displayScopedValue($jenis, (string) $field, $value)];
                    }
                    if ($rows !== []) {
                        $childSections[] = ['title' => $child['label'], 'rows' => $rows];
                    }
                }
            }
        }

        $date = $data['tgl_surat'] ?? $data['tgl_register'] ?? $data['tgl_surat_kec'] ?? null;
        $tanggal = '-';
        if ($date !== null && trim((string) $date) !== '') {
            try {
                $tanggal = Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
            } catch (\Throwable $e) {
                $tanggal = $this->safeValue($date);
            }
        }

        return [
            'title' => $judul,
            'jenis' => $jenis,
            'nomor' => $this->completeArchiveNumber($jenis, $data, $nomor, $kel, $kec),
            'tanggal' => $tanggal,
            'kelurahan' => trim((string) ($kel['nama_kel'] ?? '-')),
            'kecamatan' => trim((string) ($kec->nama_kec ?? '-')),
            'kodeInstansi' => trim((string) ($kel['inst_kode'] ?? '-')),
            'kodeWilayah' => trim((string) ($kel['inst_kode_pos'] ?? '-')),
            // Atribut kop dan jabatan diambil dari setup_kel / setup_kec arsip.
            // Tidak ada perubahan atau penulisan ke database mana pun.
            'alamatInstansi' => $this->safeValue($kel['inst_alamat'] ?? null),
            'teleponInstansi' => $this->safeValue($kel['inst_telp'] ?? null),
            'jabatanLurah' => $this->safeValue($kel['JABATAN'] ?? null),
            'namaLurahArsip' => $this->safeValue($kel['NAMA_LUR'] ?? null),
            'nipLurahArsip' => $this->safeValue($kel['NIP_LUR'] ?? null),
            'jabatanCamat' => $this->safeValue($kec->JABATAN ?? null),
            'namaCamatArsip' => $this->safeValue($kec->NAMA_PEJ ?? null),
            'nipCamatArsip' => $this->safeValue($kec->NIP_PEJ ?? null),
            'namaPemohon' => $this->firstFilled($data, [
                'nama', 'nama_lgkp', 'nm_pemohon', 'nama_jenazah',
                'nama_kk', 'nama_bayi', 'nama_kk_pemohon',
            ]),
            'sections' => $this->formatSectionsForPdf($sections),
            'childSections' => $this->formatSectionsForPdf($childSections),
            'f229' => $jenis === 'surat_kematian' ? $this->buildF229Data($data, $children, $kel, $kec) : [],
            'isF229' => $jenis === 'surat_kematian',
            'isForm' => in_array($jenis, ['surat_kematian','surat_kelahiran','surat_ktp','surat_kk','surat_kk1','surat_pindah'], true),
        ];
    }

    /**
     * Bagi nilai arsip yang sangat panjang menjadi baris lanjutan agar DomPDF
     * tidak membuat satu <tr> lebih tinggi dari satu halaman. Teks tidak
     * dipotong/dibuang; label aslinya tetap di baris pertama.
     * Hanya mengubah presentasi PDF, tidak mengubah data arsip.
     */
    private function formatSectionsForPdf(array $sections): array
    {
        foreach ($sections as &$section) {
            $formatted = [];
            foreach ($section['rows'] as $row) {
                $parts = $this->splitLongValue((string) ($row['value'] ?? ''));
                foreach ($parts as $index => $part) {
                    $formatted[] = [
                        'label' => $index === 0 ? $row['label'] : 'Lanjutan ' . $row['label'],
                        'value' => $part,
                    ];
                }
            }
            $section['rows'] = $formatted;
        }
        unset($section);
        return $sections;
    }

    private function splitLongValue(string $value): array
    {
        $limit = 340;
        $length = static fn (string $text): int => function_exists('mb_strlen')
            ? mb_strlen($text, 'UTF-8') : strlen($text);
        $slice = static fn (string $text, int $start, ?int $count = null): string => function_exists('mb_substr')
            ? mb_substr($text, $start, $count, 'UTF-8') : substr($text, $start, $count);
        $rpos = static fn (string $text, string $search) => function_exists('mb_strrpos')
            ? mb_strrpos($text, $search, 0, 'UTF-8') : strrpos($text, $search);

        $parts = [];
        $rest = $value;
        while ($length($rest) > $limit) {
            $head = $slice($rest, 0, $limit);
            $space = $rpos($head, ' ');
            $newline = $rpos($head, "\n");
            $cut = max($space === false ? 0 : $space, $newline === false ? 0 : $newline);
            if ($cut < 200) {
                $cut = $limit;
            }
            $parts[] = trim($slice($rest, 0, $cut));
            $rest = ltrim($slice($rest, $cut));
        }
        $parts[] = $rest;
        return $parts;
    }

    private function firstFilled(array $data, array $fields): string
    {
        foreach ($fields as $field) {
            if (array_key_exists($field, $data) && trim((string) ($data[$field] ?? '')) !== '') {
                return $this->safeValue($data[$field]);
            }
        }
        return '-';
    }

    private function rowsFor(array $values, array $fields): array
    {
        $rows = [];
        foreach ($fields as $field) {
            if (! array_key_exists($field, $values)) {
                continue;
            }
            $rows[] = ['label' => $this->label($field), 'value' => $this->displayValue($field, $values[$field])];
        }
        return $rows;
    }

    private function anyFilled(array $rows): bool
    {
        foreach ($rows as $row) {
            if ($row['value'] !== '-') {
                return true;
            }
        }
        return false;
    }

    /** Terjemahkan ID hanya untuk tipe dan kolom yang diminta. */
    private function displayScopedValue(string $jenis, string $field, $value): string
    {
        $text = $this->safeValue($value);
        $map = self::ARCHIVE_ENUMS[$jenis][$field] ?? null;
        if ($map !== null && preg_match('/^\d{1,3}$/', $text) === 1) {
            return $map[(int) $text] ?? ('Kode arsip ' . $text . ' (nama belum terverifikasi)');
        }
        return $this->displayValue($field, $value);
    }

    /** Tidak memodifikasi database; hanya melengkapi tampilan dari NIK dan kelurahan yang cocok. */
    private function enrichPernyataanFromNik(array $data, array $kel, ?object $kec): array
    {
        $nik = trim((string) ($data['nik'] ?? ''));
        $idKel = $this->nonEmptyPart($data['id_kel'] ?? null);
        if (! preg_match('/^\d{16}$/', $nik)) {
            return $data;
        }

        // Database penduduk lama pada dump hanya 1 baris. Tetap prioritaskan
        // jika NIK tepat cocok dan hasil pencarian tidak ambigu.
        $matches = DB::connection(self::CONNECTION)->table('data_penduduk')
            ->where('nik', $nik)->limit(2)->get();
        if ($matches->count() === 1) {
            $row = (array) $matches->first();
            $this->fillMissingFields($data, $row, [
                'nama' => ['nama_lgkp'], 'jenis_kelamin' => ['jenis_klmin'],
                'tempat_lahir' => ['tmpt_lhr'], 'tanggal_lahir' => ['tgl_lhr'],
                'agama' => ['agama'], 'pekerjaan' => ['jenis_pkrjn'],
                'pendidikan' => ['pddk_akh'], 'status' => ['stat_kwn'],
            ]);
        }

        if ($idKel !== null) {
            // Sumber: surat yang sudah diterbitkan untuk NIK + kelurahan sama.
            // Pilih terdekat sebelum tanggal Surat Pernyataan, agar identitas
            // yang baru muncul setelah penerbitan tidak mengganti histori.
            $sources = [
                ['surat_keterangan', 'nik', 'tgl_surat', [
                    'nama' => ['nama'], 'jenis_kelamin' => ['jenkel'],
                    'tempat_lahir' => ['tempat_lahir'], 'tanggal_lahir' => ['tanggal_lahir'],
                    'agama' => ['agama'], 'pekerjaan' => ['pekerjaan'],
                    'pendidikan' => ['pendidikan'], 'status' => ['status'], 'alamat' => ['alamat'],
                ]],
                ['surat_sktm', 'nik', 'tgl_surat', [
                    'nama' => ['nama'], 'jenis_kelamin' => ['kelamin'],
                    'tempat_lahir' => ['tmp_lahir'], 'tanggal_lahir' => ['tgl_lahir'],
                    'agama' => ['agama'], 'pekerjaan' => ['pekerjaan'],
                    'pendidikan' => ['pendidikan'], 'status' => ['status'], 'alamat' => ['alamat'],
                ]],
                ['surat_domisili', 'nik', 'tgl_surat', [
                    'nama' => ['nama'], 'jenis_kelamin' => ['jenkel'],
                    'tempat_lahir' => ['tempat_lahir'], 'tanggal_lahir' => ['tanggal_lahir'],
                    'agama' => ['agama'], 'pekerjaan' => ['pekerjaan'],
                    'pendidikan' => ['pendidikan'], 'status' => ['status'], 'alamat' => ['alamat'],
                ]],
                ['surat_kk', 'nik', 'tgl_surat', [
                    'nama' => ['nm_pemohon'], 'jenis_kelamin' => ['kelamin_p'],
                    'tempat_lahir' => ['tmp_lahir_p'], 'tanggal_lahir' => ['tgl_lahir_p'],
                    'agama' => ['agama_p'], 'pekerjaan' => ['pekerjaan_p'],
                    'pendidikan' => ['pendidikan_p'], 'status' => ['status_p'],
                    'alamat' => ['alamat_p'], 'rt' => ['rt'], 'rw' => ['rw'],
                ]],
                ['surat_usaha', 'nik', 'tgl_surat', [
                    'nama' => ['nama'], 'jenis_kelamin' => ['jenkel'],
                    'tempat_lahir' => ['tempat_lahir'], 'tanggal_lahir' => ['tanggal_lahir'],
                    'agama' => ['agama'], 'pekerjaan' => ['pekerjaan'],
                    'status' => ['status'], 'alamat' => ['alamat'],
                ]],
                ['surat_pindah', 'nik_pemohon', 'tgl_surat', [
                    'nama' => ['nm_pemohon'], 'alamat' => ['alamat_asal'],
                    'rt' => ['rt_asal'], 'rw' => ['rw_asal'],
                ]],
            ];
            foreach ($sources as [$table, $nikColumn, $dateColumn, $fieldMap]) {
                $query = DB::connection(self::CONNECTION)->table($table)
                    ->where($nikColumn, $nik)->where('id_kel', $idKel);
                $date = $this->nonEmptyPart($data['tgl_surat'] ?? null);
                if ($date !== null) {
                    $query->where($dateColumn, '<=', $date);
                }
                $row = $query->orderByDesc($dateColumn)->first();
                if ($row !== null) {
                    $this->fillMissingFields($data, (array) $row, $fieldMap);
                }
                $complete = true;
                foreach (['nama','jenis_kelamin','tempat_lahir','tanggal_lahir','agama','pekerjaan','pendidikan','status','alamat','rt','rw'] as $field) {
                    if ($this->nonEmptyPart($data[$field] ?? null) === null) {
                        $complete = false;
                        break;
                    }
                }
                if ($complete) break;
            }
        }
        if ($this->nonEmptyPart($data['rt'] ?? null) === null
            || $this->nonEmptyPart($data['rw'] ?? null) === null) {
            $address = (string) ($data['alamat'] ?? '');
            if (preg_match('/\bRT\.?\s*[:.\/-]?\s*0*(\d{1,3})\b.*?\bRW\.?\s*[:.\/-]?\s*0*(\d{1,3})\b/iu', $address, $m)) {
                $data['rt'] = $this->nonEmptyPart($data['rt'] ?? null) ?? $m[1];
                $data['rw'] = $this->nonEmptyPart($data['rw'] ?? null) ?? $m[2];
            }
        }
        if ($this->nonEmptyPart($data['kelurahan'] ?? null) === null) {
            $data['kelurahan'] = $kel['nama_kel'] ?? '-';
        }
        if ($this->nonEmptyPart($data['kecamatan'] ?? null) === null) {
            $data['kecamatan'] = $kec->nama_kec ?? '-';
        }
        return $data;
    }

    private function fillMissingFields(array &$target, array $from, array $map): void
    {
        foreach ($map as $targetField => $sources) {
            if ($this->nonEmptyPart($target[$targetField] ?? null) !== null) continue;
            foreach ($sources as $source) {
                $candidate = $this->nonEmptyPart($from[$source] ?? null);
                if ($candidate !== null) {
                    $target[$targetField] = $candidate;
                    break;
                }
            }
        }
    }

    /** Formulir F-2.29 arsip: bagian dan urutan mengikuti contoh pengguna. */
    private function buildF229Data(array $data, array $children, array $kel, ?object $kec): array
    {
        $p = [];
        foreach ($children as $child) {
            if (($child['table'] ?? '') === 'surat_kematian_p') {
                foreach ($child['records'] as $record) {
                    $p = (array) $record;
                    break;
                }
            }
        }
        $date = static function ($v): string {
            $v = trim((string) ($v ?? ''));
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) {
                return $m[3] . ' / ' . $m[2] . ' / ' . $m[1];
            }
            return $v !== '' ? $v : '-';
        };
        $r = fn ($label, $value) => ['label' => $label, 'value' => $this->safeValue($value)];
        $childrenRows = [];
        foreach (['AYAH'=>'a', 'IBU'=>'i', 'PELAPOR'=>'p', 'SAKSI 1'=>'s1', 'SAKSI 2'=>'s2'] as $title=>$suffix) {
            $birth = $date($p['lahir_'.$suffix] ?? null);
            $age = $this->safeValue($p['umur_'.$suffix] ?? null);
            $birthAge = $birth . ($age !== '-' ? '  |  Umur: '.$age.' tahun' : '');
            $jobs = $this->displayValue('pekerjaan_'.$suffix, $p['pekerjaan_'.$suffix] ?? null);
            $address = $this->safeValue($p['alamat_'.$suffix] ?? null);
            $addressParts = [];
            foreach (['desa'=>'Kelurahan', 'kec'=>'Kecamatan', 'kab'=>'Kab/Kota', 'prop'=>'Provinsi'] as $name=>$label) {
                $v = $this->safeValue($p[$name.'_'.$suffix] ?? null);
                if ($v !== '-') $addressParts[] = $label . ': ' . $v;
            }
            if ($addressParts !== []) $address .= '  (' . implode('; ', $addressParts) . ')';
            $childrenRows[] = [
                'title'=>$title,
                'rows'=>[
                    $r('NIK', $p['nik_'.$suffix] ?? null),
                    $r('Nama Lengkap', $p['nama_'.$suffix] ?? null),
                    $r('Tanggal Lahir / Umur', $birthAge),
                    $r('Pekerjaan', $jobs),
                    $r('Alamat', $address),
                ],
            ];
        }
        $jenazahAlamat = $this->safeValue($data['alamat_jenazah'] ?? null);
        $addresses = [];
        foreach (['rt_jenazah'=>'RT','rw_jenazah'=>'RW','kel_jenazah'=>'Kelurahan','kec_jenazah'=>'Kecamatan','prop_jenazah'=>'Provinsi'] as $field=>$label) {
            $v = $this->safeValue($data[$field] ?? null);
            if ($v !== '-') $addresses[] = $label.': '.$v;
        }
        if ($addresses !== []) $jenazahAlamat .= '  (' . implode('; ', $addresses) . ')';
        $lahirUmur = $date($data['lahir_jenazah'] ?? null);
        if ($this->safeValue($data['umur'] ?? null) !== '-') $lahirUmur .= '  |  Umur: '.$this->safeValue($data['umur']).' tahun';
        $rows = [
            $r('NIK', $data['nik_jenazah'] ?? null),
            $r('Nama Lengkap', $data['nama_jenazah'] ?? null),
            $r('Jenis Kelamin', $this->displayValue('kelamin_jenazah', $data['kelamin_jenazah'] ?? null)),
            $r('Tanggal Lahir / Umur', $lahirUmur),
            $r('Tempat Lahir', $data['tmplhr_jenazah'] ?? null),
            $r('Agama', $this->displayValue('agama_jenazah', $data['agama_jenazah'] ?? null)),
            $r('Pekerjaan', $this->displayValue('pekerjaan_jenazah', $data['pekerjaan_jenazah'] ?? null)),
            $r('Alamat', $jenazahAlamat),
            $r('Anak Ke', $data['anak_ke'] ?? null),
            $r('Tanggal Kematian', $date($data['tgl_kematian'] ?? null)),
            $r('Pukul', $data['pukul'] ?? null),
            $r('Sebab Kematian', $data['sebab'] ?? null),
            $r('Tempat Kematian', $data['tempat_kematian'] ?? null),
            $r('Yang Menerangkan', $data['yg_menerangkan'] ?? null),
        ];
        return [
            'kodeWilayah' => $this->firstFilled($data, ['kode_wilayah']) !== '-' ? $this->firstFilled($data, ['kode_wilayah']) : $this->safeValue($kel['inst_kode_pos'] ?? null),
            'noKK' => $this->safeValue($data['no_kk'] ?? null),
            'namaKK' => $this->safeValue($data['nama_kk'] ?? null),
            'jenazah' => $rows,
            'related' => $childrenRows,
        ];
    }

    private function isTechnical(string $field): bool
    {
        $field = strtolower($field);
        return in_array($field, self::TECHNICAL, true)
            || preg_match('/(?:file|token|gambar|barcode|password|signature|validator|tanda_tangan)/i', $field) === 1;
    }

    private function label(string $field): string
    {
        if (isset(self::LABELS[$field])) {
            return self::LABELS[$field];
        }
        $suffix = $this->referenceSuffix($field);
        if ($suffix !== null) {
            $base = $this->referenceType($field);
            $baseLabel = match ($base) {
                'kelamin' => 'Jenis Kelamin',
                'status' => 'Status Perkawinan',
                'pendidikan' => 'Pendidikan',
                'pekerjaan' => 'Pekerjaan',
                'agama' => 'Agama',
                default => null,
            };
            if ($baseLabel !== null) {
                $suffixLabel = [
                    'p' => 'Pemohon / Pelapor', 'a' => 'Ayah', 'i' => 'Ibu',
                    's1' => 'Saksi 1', 's2' => 'Saksi 2', '1' => '1',
                    'ayah' => 'Ayah', 'ibu' => 'Ibu', 'jenazah' => 'Jenazah',
                    'bayi' => 'Bayi', 'anak' => 'Anak', 'pemohon' => 'Pemohon',
                ];
                return $baseLabel . ' ' . ($suffixLabel[$suffix] ?? ucwords($suffix));
            }
        }
        return ucwords(str_replace('_', ' ', $field));
    }

    /**
     * Memastikan nomor PDF lengkap: kode jenis/nomor urut/inst_kode/tahun.
     * Kelurahan diutamakan jika nomor terdaftar di kelurahan; untuk surat
     * yang hanya bernomor kecamatan, ambil inst_kode dari setup_kec.
     * Tidak menggunakan tahun saat ini atau mengarang segmen yang kosong.
     */
    private function completeArchiveNumber(string $jenis, array $data, string $existing, array $kel, ?object $kec): string
    {
        // surat_kk tidak menyimpan kolom kode jenis surat kelurahan, sementara
        // kolom kode kecamatan dalam dump seluruhnya NULL. Lengkapi semua
        // segmen yang benar-benar tersedia tanpa mengarang kode surat.
        if ($jenis === 'surat_kk' && array_key_exists('nourut_surat_kel', $data)
            && $this->nonEmptyPart($data['kd_jenis_surat_kel'] ?? null) === null
            && $this->nonEmptyPart($data['kd_jenis_surat_kec'] ?? null) === null) {
            $urut = $this->nonEmptyPart($data['nourut_surat_kel'] ?? null);
            $kode = $this->nonEmptyPart($kel['inst_kode'] ?? null);
            $tahun = $this->dateYear($data, ['tgl_surat','tgl_register','tgl_surat_kec']);
            if ($urut !== null && $kode !== null && $tahun !== null) {
                return implode('/', [$urut, $kode, $tahun]);
            }
        }
        $yearKel = $this->dateYear($data, ['tgl_surat', 'tgl_register', 'tgl_surat_kec', 'tanggal_surat']);
        $yearKec = $this->dateYear($data, ['tgl_surat_kec', 'tgl_surat', 'tgl_register', 'tanggal_surat']);
        $kelKode = $this->nonEmptyPart($kel['inst_kode'] ?? null);
        $kecKode = $this->nonEmptyPart($kec->inst_kode ?? null);

        $jenisKel = $this->nonEmptyPart($data['kd_jenis_surat_kel'] ?? null);
        $urutKel = $this->nonEmptyPart($data['nourut_surat_kel'] ?? null);
        $jenisKec = $this->nonEmptyPart($data['kd_jenis_surat_kec'] ?? null);
        $urutKec = $this->nonEmptyPart($data['nourut_surat_kec'] ?? null);

        if ($jenisKel !== null && $urutKel !== null && $kelKode !== null && $yearKel !== null) {
            return implode('/', [$jenisKel, $urutKel, $kelKode, $yearKel]);
        }
        if ($jenisKec !== null && $urutKec !== null && $kecKode !== null && $yearKec !== null) {
            return implode('/', [$jenisKec, $urutKec, $kecKode, $yearKec]);
        }

        // Surat yang menyimpan kode dan nomor sebagai 1 kolom/nomor sebelumnya.
        $fallback = $this->nonEmptyPart($existing);
        if ($fallback !== null) {
            $parts = array_map('trim', explode('/', $fallback));
            if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                $inst = $kelKode ?? $kecKode;
                $year = $kelKode !== null ? $yearKel : $yearKec;
                if ($inst !== null && $year !== null) {
                    return implode('/', [$parts[0], $parts[1], $inst, $year]);
                }
            }
            return $fallback;
        }
        return '-';
    }

    private function nonEmptyPart($value): ?string
    {
        $part = trim((string) ($value ?? ''));
        return ($part === '' || $part === '-' || strtoupper($part) === 'NULL') ? null : $part;
    }

    /** Hanya tahun berdasarkan tanggal penerbitan yang benar-benar tersimpan. */
    private function dateYear(array $data, array $fields): ?string
    {
        foreach ($fields as $field) {
            $value = $this->nonEmptyPart($data[$field] ?? null);
            if ($value !== null && preg_match('/^((?:19|20)\d{2})-(?:0[1-9]|1[0-2])-(?:0[1-9]|[12]\d|3[01])/', $value, $matches)) {
                return $matches[1];
            }
        }
        return null;
    }

    /**
     * Arsip KK tambahan kadang tidak punya id_kel. Hanya cocokkan wilayah
     * melalui nama + no_kec dan hanya jika hasil tepat satu kelurahan.
     * Bila ambigu, dibiarkan apa adanya; jangan menerka identitas wilayah.
     */
    private function resolveArchiveRegion(array $data, array $kel, ?object $kec): array
    {
        if ($this->nonEmptyPart($kel['inst_kode'] ?? null) === null && empty($data['id_kel'])) {
            $namaKel = $this->nonEmptyPart($data['kelurahan'] ?? null);
            if ($namaKel !== null) {
                $query = DB::connection(self::CONNECTION)->table('setup_kel')
                    ->where('nama_kel', $namaKel);
                $noKec = $this->nonEmptyPart($data['no_kec'] ?? null);
                if ($noKec !== null) {
                    $query->where('no_kec', $noKec);
                }
                $matched = $query->limit(2)->get();
                if ($matched->count() === 1) {
                    $kel['inst_kode'] = $matched->first()->inst_kode ?? '-';
                    $kel['no_kec'] = $matched->first()->no_kec ?? null;
                }
            }
        }
        if ($this->nonEmptyPart($kec->inst_kode ?? null) === null) {
            $noKec = $this->nonEmptyPart($kel['no_kec'] ?? $data['no_kec'] ?? null);
            if ($noKec !== null) {
                $found = DB::connection(self::CONNECTION)->table('setup_kec')
                    ->where('no_kec', $noKec)->first();
                if ($found !== null) {
                    $kec = (object) array_merge((array) ($kec ?? (object) []), ['inst_kode' => $found->inst_kode ?? '-']);
                }
            }
        }
        return [$kel, $kec];
    }

    /** Semua tabel rujukan benar-benar ada pada dump esuket_lama. */
    private function lookupReference(string $type, string $code): ?string
    {
        if (! isset(self::REFERENCES[$type])) {
            return null;
        }
        [$table, $key, $name] = self::REFERENCES[$type];
        if (! array_key_exists($type, $this->referenceCache)) {
            $values = DB::connection(self::CONNECTION)->table($table)
                ->get([$key, $name]);
            $map = [];
            foreach ($values as $record) {
                $id = trim((string) ($record->{$key} ?? ''));
                $label = trim((string) ($record->{$name} ?? ''));
                if ($id !== '' && $label !== '') {
                    $map[(string) ((int) $id)] = $label;
                }
            }
            $this->referenceCache[$type] = $map;
        }
        return $this->referenceCache[$type][(string) ((int) $code)] ?? null;
    }

    private function referenceSuffix(string $field): ?string
    {
        if (preg_match('/^(?:jenis_kelamin|kelamin|jenkel|pendidikan|pekerjaan|agama|status)_(jenazah|bayi|ibu|ayah|pemohon|anak|p|a|i|s1|s2|1)$/i', $field, $matches)) {
            return strtolower($matches[1]);
        }
        return null;
    }

    private function referenceType(string $field): ?string
    {
        $field = strtolower($field);
        if (isset(self::REFERENCES[$field])) {
            return $field;
        }
        if (in_array($field, ['jenkel', 'jenis_kelamin', 'jenis_kelamin_bayi', 'jenkel1'], true)) {
            return 'kelamin';
        }
        if ($field === 'status_perkawinan') {
            return 'status';
        }
        if ($this->referenceSuffix($field) === null) {
            return null;
        }
        $base = explode('_', $field, 2)[0];
        if ($base === 'jenis' || $base === 'jenkel') {
            return 'kelamin';
        }
        return isset(self::REFERENCES[$base]) ? $base : null;
    }

    /** Kode master dikonversi menjadi label, nilai teks asli tetap utuh. */
    private function displayValue(string $field, $value): string
    {
        $text = $this->safeValue($value);
        if ($this->referenceType($field) === 'kelamin') {
            $upper = strtoupper($text);
            if (in_array($upper, ['L', 'LK', 'LKI'], true)) return 'LAKI-LAKI';
            if (in_array($upper, ['P', 'PR', 'PRP'], true)) return 'PEREMPUAN';
        }
        if ($text === '-' || preg_match('/^\d{1,5}$/', $text) !== 1) {
            return $text;
        }
        $type = $this->referenceType($field);
        if ($type === null) {
            return $text; // NIK, RT/RW, nomor urut, rupiah, dll tetap angka.
        }
        $name = $this->lookupReference($type, $text);
        if ($name !== null) {
            return $this->safeValue($name);
        }
        if ($type === 'status' && isset(self::STATUS_PERKAWINAN_STANDAR[(int) $text])) {
            return self::STATUS_PERKAWINAN_STANDAR[(int) $text];
        }
        // Master tidak tersedia/ID tidak ditemukan: jangan merekayasa nama.
        return 'Kode arsip ' . $text . ' (referensi tidak tersedia)';
    }

    private function safeValue($value): string
    {
        if ($value === null || trim((string) $value) === '') {
            return '-';
        }
        $text = trim(strip_tags((string) $value));
        $text = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/u', ' ', $text) ?? $text;
        return function_exists('mb_substr') ? mb_substr($text, 0, 5000) : substr($text, 0, 5000);
    }
}
