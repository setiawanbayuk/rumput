<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Services\SuratLamaPdfBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Skpd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Arsip surat dari esuket_lama. SELECT ONLY, tanpa UPDATE/DELETE/INSERT.
 * ID kelurahan sistem lama tidak sama dengan id skpds modern, sehingga
 * perbandingan wilayah dilakukan melalui setup_kel + setup_kec.
 */
class SuratLamaController extends Controller
{
    private const CONNECTION = 'mysql_lama';

    private const ALLOWED_ROLES = [1, 3, 4, 5, 6, 7, 9, 10];

    // Hanya tabel dokumen utama (bukan tabel anak / data penduduk / log).
    private const JENIS = [
        'surat_blmnikah' => 'Surat Keterangan Belum Menikah',
        'surat_borokerja' => 'Surat Keterangan Boro Kerja',
        'surat_domisili' => 'Surat Keterangan Domisili',
        'surat_domisiliperorangan' => 'Surat Domisili Perorangan',
        'surat_kelahiran' => 'Surat Keterangan Kelahiran',
        'surat_kematian' => 'Surat Keterangan Kematian',
        'surat_keterangan' => 'Surat Keterangan',
        'surat_kk' => 'Surat Kartu Keluarga',
        'surat_kk1' => 'Surat Kartu Keluarga (Arsip Tambahan)',
        'surat_ktp' => 'Surat KTP',
        'surat_penghasilan' => 'Surat Keterangan Penghasilan',
        'surat_pernyataan' => 'Surat Pernyataan',
        'surat_pindah' => 'Surat Pindah',
        'surat_skck' => 'Surat Pengantar SKCK',
        'surat_sktm' => 'Surat Keterangan Tidak Mampu (SKTM)',
        'surat_usaha' => 'Surat Keterangan Usaha',
        'surat_usaha_luar' => 'Surat Usaha Luar',
    ];

    private const CHILD_TABLES = [
        'surat_kematian' => [['surat_kematian_p', 'id_surat_kematian', 'Data Ayah, Ibu, Pelapor dan Saksi']],
        'surat_kelahiran' => [
            ['surat_kelahiran_k', 'id_surat_kelahiran', 'Data Orang Tua'],
            ['surat_kelahiran_p', 'id_surat_kelahiran', 'Data Pelapor dan Saksi'],
        ],
        'surat_borokerja' => [['surat_borokerja_pengikut', 'id_borokerja', 'Data Pengikut']],
        'surat_kk' => [['surat_kk_p', 'id', 'Anggota Keluarga']],
        'surat_pindah' => [['surat_pindah_d', 'id', 'Anggota Pindah']],
    ];

    public function index(Request $request)
    {
        $this->authorizePetugas();
        $this->ensureSeparateDatabase();

        $filter = $request->validate([
            'jenis' => ['nullable', 'string', Rule::in(array_keys(self::JENIS))],
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $jenis = $filter['jenis'] ?? '';
        $tahun = $filter['tahun'] ?? '';
        $search = trim($filter['q'] ?? '');
        $scope = $this->scopeWilayah();
        $allowedJenis = self::JENIS;
        if ($scope['type'] !== 'all') {
            // Tabel tambahan KK ini tidak memiliki id_kel, sehingga tidak dapat
            // diverifikasi cakupan wilayahnya secara aman.
            unset($allowedJenis['surat_kk1']);
        }
        abort_if($jenis !== '' && ! array_key_exists($jenis, $allowedJenis), 403);

        $rows = null;
        $years = [];
        $error = null;
        $meta = [];
        if ($jenis !== '') {
            try {
                $meta = $this->metaTable($jenis);
                abort_if($scope['type'] !== 'all' && ! $meta['has_kel'], 403);

                $base = $this->scopedQuery($jenis, $scope, $meta);
                if ($meta['date'] !== null) {
                    $years = (clone $base)
                        ->whereNotNull($meta['date'])
                        ->selectRaw('DISTINCT YEAR(`' . $meta['date'] . '`) as tahun')
                        ->orderByDesc('tahun')
                        ->pluck('tahun')
                        ->filter(fn ($value) => (int) $value >= 1900 && (int) $value <= 2100)
                        ->values()->all();
                }

                if ($tahun !== '') {
                    if ($meta['date'] === null) {
                        $base->whereRaw('1 = 0');
                    } else {
                        $base->whereYear($meta['date'], (int) $tahun);
                    }
                }
                if ($search !== '') {
                    $this->applySearch($base, $meta, $search);
                }

                $columns = array_unique(array_filter(array_merge(
                    [$meta['pk'], 'id_kel', $meta['date'], $meta['name'], $meta['nik']],
                    $meta['numbers']
                )));
                $columns = array_values(array_intersect($columns, $meta['columns']));
                $rows = $base->select($columns)
                    ->orderByDesc($meta['pk'])->paginate(20)->withQueryString();
            } catch (\Illuminate\Database\QueryException $e) {
                report($e);
                $error = 'Tidak dapat membaca arsip. Periksa koneksi database esuket_lama dan izin SELECT.';
            } catch (\PDOException $e) {
                report($e);
                $error = 'Koneksi database arsip belum tersedia.';
            }
        }

        return view('tools.surat-lama.index', [
            'title' => 'Surat Lama',
            'jenisOptions' => $allowedJenis,
            'jenis' => $jenis,
            'tahun' => $tahun,
            'search' => $search,
            'rows' => $rows,
            'years' => $years,
            'error' => $error,
            'scope' => $scope,
            'meta' => $meta,
            'kelMap' => $scope['kel_map'],
        ]);
    }

    public function show(Request $request, string $jenis, int $id, SuratLamaPdfBuilder $builder)
    {
        $this->authorizePetugas();
        $this->ensureSeparateDatabase();
        abort_unless(array_key_exists($jenis, self::JENIS), 404);

        $scope = $this->scopeWilayah();
        $meta = $this->metaTable($jenis);
        abort_if($scope['type'] !== 'all' && ! $meta['has_kel'], 403);
        $record = $this->scopedQuery($jenis, $scope, $meta)->where($meta['pk'], $id)->first();
        abort_if($record === null, 404);

        if ($request->boolean('pdf')) {
            return $this->renderArsipPdf($request, $jenis, $id, $record, $builder);
        }

        return view('tools.surat-lama.show', [
            'title' => 'Detail Surat Lama',
            'jenisLabel' => self::JENIS[$jenis],
            'jenis' => $jenis,
            'record' => $record,
            'meta' => $meta,
            'scope' => $scope,
            'nomor' => $this->nomorSurat((array) $record),
            'kelurahan' => $scope['kel_map'][(int) ($record->id_kel ?? -1)] ?? '-',
        ]);
    }

    /**
     * Menghasilkan ulang visual surat dari arsip DATA saja. Tidak memanggil
     * generator surat operasional, TTE, QR, atau menyimpan PDF baru.
     */
    private function renderArsipPdf(Request $request, string $jenis, int $id, object $record, SuratLamaPdfBuilder $builder)
    {
        // Otorisasi role, wilayah, dan kepemilikan surat telah dijalankan oleh show().
        $kel = null;
        $kec = null;
        if (isset($record->id_kel) && $record->id_kel !== null) {
            $kel = DB::connection(self::CONNECTION)->table('setup_kel')
                ->where('id_kel', $record->id_kel)->first();
            if ($kel !== null) {
                $kec = DB::connection(self::CONNECTION)->table('setup_kec')
                    ->where('no_kec', $kel->no_kec)->first();
            }
        }
        $kelData = $kel !== null ? (array) $kel : [
            'nama_kel' => $record->kelurahan ?? $record->kel_asal ?? '-',
            'inst_kode' => '-', 'inst_kode_pos' => '-',
        ];
        $kec = $kec ?? (object) ['nama_kec' => $record->kecamatan ?? $record->kec_asal ?? '-'];

        $children = [];
        // Data anak diambil dari koneksi arsip hanya setelah surat induk berizin.
        foreach (self::CHILD_TABLES[$jenis] ?? [] as [$table, $foreignKey, $label]) {
            if (! Schema::connection(self::CONNECTION)->hasTable($table)
                || ! Schema::connection(self::CONNECTION)->hasColumn($table, $foreignKey)) {
                continue;
            }
            $children[] = [
                'table' => $table, 'label' => $label,
                'records' => DB::connection(self::CONNECTION)->table($table)
                    ->where($foreignKey, $id)->limit(100)->get(),
            ];
        }

        $viewData = $builder->build(
            $jenis, $record, self::JENIS[$jenis], $this->nomorSurat((array) $record),
            $kelData, $kec, $children
        );
        // Format mengikuti contoh DOCX pengguna: mayoritas F4 (210 x 330 mm),
        // khusus formulir kematian F-2.29 memakai A4 (210 x 297 mm).
        $paper = $jenis === 'surat_kematian'
            ? 'a4'
            : [0, 0, 595.276, 935.433];
        $pdf = Pdf::loadView('tools.surat-lama.pdf', $viewData)
            ->setPaper($paper, 'portrait')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
            ]);
        $filename = 'arsip-' . $jenis . '-' . $id . '.pdf';
        $response = $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
        return $response->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    private function authorizePetugas(): void
    {
        abort_unless(auth()->check() && in_array((int) auth()->user()->role_id, self::ALLOWED_ROLES, true), 403);
    }

    private function ensureSeparateDatabase(): void
    {
        $oldName = (string) config('database.connections.' . self::CONNECTION . '.database');
        $activeName = (string) config('database.connections.' . config('database.default') . '.database');
        abort_if($oldName === '' || $oldName === $activeName, 503, 'Konfigurasi database arsip harus berbeda dengan database E-SUKET operasional.');
    }

    private function metaTable(string $jenis): array
    {
        abort_unless(array_key_exists($jenis, self::JENIS), 404);
        abort_unless(Schema::connection(self::CONNECTION)->hasTable($jenis), 404, 'Tabel arsip tidak ditemukan.');
        $columns = Schema::connection(self::CONNECTION)->getColumnListing($jenis);
        $pick = static fn (array $names) => collect($names)->first(fn ($col) => in_array($col, $columns, true));

        $pk = $pick(['id', 'id_skck']);
        abort_if($pk === null, 404, 'Kunci utama arsip tidak ditemukan.');
        return [
            'pk' => $pk,
            'date' => $pick(['tgl_surat', 'tgl_register', 'tgl_surat_kec', 'tanggal_surat']),
            'name' => $pick(['nama', 'nama_jenazah', 'nama_bayi', 'nm_pemohon', 'nama_kk', 'nama_usaha', 'nm_kk_asal']),
            'nik' => $pick(['nik', 'nik_jenazah', 'nik_pemohon', 'nik_pelapor', 'nik_ibu', 'nik_ayah', 'nik_kepala']),
            'nik_fields' => array_values(array_filter($columns, static fn ($col) => preg_match('/^nik(?:_|$)/i', $col) === 1)),
            'numbers' => array_values(array_intersect([
                'register', 'no_surat', 'nourut_surat_kel', 'nourut_surat_kec',
                'kd_jenis_surat_kel', 'kd_jenis_surat_kec', 'no_kk',
            ], $columns)),
            'has_kel' => in_array('id_kel', $columns, true),
            'columns' => $columns,
        ];
    }

    private function scopedQuery(string $jenis, array $scope, array $meta)
    {
        $query = DB::connection(self::CONNECTION)->table($jenis);
        if ($scope['type'] !== 'all') {
            $query->whereIn('id_kel', $scope['kel_ids']);
        }
        return $query;
    }

    private function applySearch($query, array $meta, string $search): void
    {
        // Seluruh nama kolom berasal dari Schema listing dan whitelist internal.
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
        $fields = array_unique(array_merge($meta['nik_fields'], $meta['numbers']));
        if ($fields === []) {
            $query->whereRaw('1 = 0');
            return;
        }
        // Pencarian juga menerima nomor utuh: kode/urut/kode-instansi/tahun.
        $parts = preg_split('/\s*\/\s*/', $search);
        $fullNumber = count($parts) === 4
            && preg_match('/^\d{4}$/', $parts[3]) === 1
            && in_array('kd_jenis_surat_kel', $fields, true)
            && in_array('nourut_surat_kel', $fields, true)
            && $meta['has_kel'] && $meta['date'] !== null;
        $kodeKelIds = [];
        if ($fullNumber) {
            $kode = preg_replace('/[^0-9]/', '', $parts[2]);
            $suffix = substr($kode, -3);
            if ($suffix !== '') {
                $kodeKelIds = DB::connection(self::CONNECTION)->table('setup_kel')
                    ->whereRaw("REPLACE(REPLACE(inst_kode, '.', ''), '-', '') LIKE ?", ['%' . $suffix])
                    ->pluck('id_kel')->map(fn ($x) => (int) $x)->all();
            }
        }
        $query->where(function ($q) use ($fields, $like, $meta, $fullNumber, $parts, $kodeKelIds) {
            foreach ($fields as $field) {
                $q->orWhere($field, 'like', $like);
            }
            // Nomor surat gabungan, bila pengguna menyalin format kode/nomor.
            if (in_array('kd_jenis_surat_kel', $fields, true) && in_array('nourut_surat_kel', $fields, true)) {
                $q->orWhereRaw("CONCAT_WS('/', `kd_jenis_surat_kel`, `nourut_surat_kel`) LIKE ?", [$like]);
            }
            if ($fullNumber && $kodeKelIds !== []) {
                $q->orWhere(function ($qq) use ($meta, $parts, $kodeKelIds) {
                    $qq->where('kd_jenis_surat_kel', $parts[0])
                        ->where('nourut_surat_kel', $parts[1])
                        ->whereIn('id_kel', $kodeKelIds)
                        ->whereYear($meta['date'], (int) $parts[3]);
                });
            }
        });
    }

    /** Mencocokkan wilayah berdasarkan nama resmi, bukan ID antardatabase. */
    private function scopeWilayah(): array
    {
        $user = auth()->user();
        $role = (int) $user->role_id;
        $kelRows = DB::connection(self::CONNECTION)->table('setup_kel')
            ->get(['id_kel', 'nama_kel', 'no_kec']);
        $kelMap = $kelRows->mapWithKeys(fn ($r) => [(int) $r->id_kel => (string) $r->nama_kel])->all();
        if ($role === 7) {
            return ['type' => 'all', 'label' => 'Seluruh Kota Kediri', 'kel_ids' => [], 'kel_map' => $kelMap];
        }

        $skpd = Skpd::with(['kelurahan', 'kecamatan'])->find($user->id_instansi);
        abort_if(! $skpd, 403, 'Akun belum mempunyai instansi yang valid.');
        $isKecamatan = in_array($role, [5, 6, 10], true);
        $legacyKec = DB::connection(self::CONNECTION)->table('setup_kec')->get(['no_kec', 'nama_kec']);
        $kecName = $this->normalizeName(optional($skpd->kecamatan)->nama ?: '');
        if ($kecName === '') {
            $idKec = (string) ($skpd->id_kec ?: substr((string) $skpd->id_region, 0, 8));
            $kecName = $this->normalizeName(optional(Kecamatan::find($idKec))->nama ?: '');
        }
        if ($isKecamatan) {
            if ($kecName === '') {
                $kecName = $this->normalizeName($skpd->nama ?? '');
            }
            $kecIds = $legacyKec->filter(fn ($r) => $this->normalizeName($r->nama_kec) === $kecName)
                ->pluck('no_kec')->map(fn ($v) => (int) $v)->all();
            abort_unless(count($kecIds) === 1, 403, 'Kecamatan akun belum dapat dipetakan dengan data lama.');
            $ids = $kelRows->whereIn('no_kec', $kecIds)->pluck('id_kel')->map(fn ($v) => (int) $v)->values()->all();
            abort_if($ids === [], 403);
            return [
                'type' => 'kecamatan', 'label' => 'Kecamatan ' . $this->displayName(optional($skpd->kecamatan)->nama ?: $skpd->nama),
                'kel_ids' => $ids, 'kel_map' => $kelMap,
            ];
        }

        $kelName = $this->normalizeName(optional($skpd->kelurahan)->nama ?: ($skpd->nama ?? ''));
        $matches = $kelRows->filter(function ($r) use ($kelName, $kecName, $legacyKec) {
            if ($kelName === '' || $this->normalizeName($r->nama_kel) !== $kelName) {
                return false;
            }
            if ($kecName === '') {
                return true;
            }
            $oldKecName = optional($legacyKec->firstWhere('no_kec', $r->no_kec))->nama_kec;
            return $this->normalizeName($oldKecName ?? '') === $kecName;
        });
        // Jika nama ambigu atau tidak ditemukan, blokir (fail closed) agar tak bocor lintas wilayah.
        abort_unless($matches->count() === 1, 403, 'Kelurahan akun belum dapat dipetakan dengan data lama.');
        return [
            'type' => 'kelurahan', 'label' => 'Kelurahan ' . $this->displayName(optional($skpd->kelurahan)->nama ?: $skpd->nama),
            'kel_ids' => [(int) $matches->first()->id_kel], 'kel_map' => $kelMap,
        ];
    }

    private function normalizeName(?string $text): string
    {
        $name = trim((string) $text);
        $name = function_exists('mb_strtoupper') ? mb_strtoupper($name, 'UTF-8') : strtoupper($name);
        $name = preg_replace('/^(KELURAHAN|KECAMATAN|KEL\.|KEC\.)\s+/u', '', $name);
        // Variasi nama pada arsip (mis. BANJAR MLATI vs BANJARMLATI).
        return preg_replace('/[^\p{L}\p{N}]/u', '', $name);
    }

    private function displayName(?string $text): string
    {
        return trim((string) preg_replace('/^(KELURAHAN|KECAMATAN|KEL\.|KEC\.)\s+/iu', '', trim((string) $text)));
    }

    /** Menggunakan nilai nomor arsip apa adanya, tidak menerbitkan nomor baru. */
    public static function nomorSurat(array $record): string
    {
        foreach (['no_surat', 'register'] as $field) {
            if (trim((string) ($record[$field] ?? '')) !== '') {
                return trim((string) $record[$field]);
            }
        }
        $kode = trim((string) ($record['kd_jenis_surat_kel'] ?? ''));
        $nomor = trim((string) ($record['nourut_surat_kel'] ?? ''));
        if ($kode !== '' && $nomor !== '') {
            return $kode . ' / ' . $nomor;
        }
        return $nomor ?: ($kode ?: '-');
    }
}
