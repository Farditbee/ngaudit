<?php

namespace App\Http\Controllers\Anev;

use App\DataTables\Anev\AnevKodeTemuanDataTable;
use App\Http\Controllers\Controller;
use App\Models\KkaTabulasi;
use App\Models\StrukturPerangkatDaerah;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnevTabulasiController extends Controller
{
    /**
     * Tampilkan Anev Tabulasi Per Bidang untuk lingkup Dinas.
     */
    public function dinas(Request $request): View
    {
        return $this->renderView($request, 'Dinas');
    }

    /**
     * Tampilkan Anev Tabulasi Per Bidang untuk lingkup Kecamatan.
     */
    public function kecamatan(Request $request): View
    {
        return $this->renderView($request, 'Kecamatan');
    }

    /**
     * Tampilkan Anev Tabulasi Per Tipe Temuan untuk lingkup Dinas.
     */
    public function dinasTipeTemuan(Request $request): View
    {
        return $this->renderTipeTemuanView($request, 'Dinas');
    }

    /**
     * Tampilkan Anev Tabulasi Per Tipe Temuan untuk lingkup Kecamatan.
     */
    public function kecamatanTipeTemuan(Request $request): View
    {
        return $this->renderTipeTemuanView($request, 'Kecamatan');
    }

    /**
     * Tampilkan Anev Per Kode Temuan untuk lingkup Dinas.
     */
    public function dinasKodeTemuan(Request $request, AnevKodeTemuanDataTable $dataTable): View|JsonResponse
    {
        return $this->renderKodeTemuanView($request, 'Dinas', $dataTable);
    }

    /**
     * Tampilkan Anev Per Kode Temuan untuk lingkup Kecamatan.
     */
    public function kecamatanKodeTemuan(Request $request, AnevKodeTemuanDataTable $dataTable): View|JsonResponse
    {
        return $this->renderKodeTemuanView($request, 'Kecamatan', $dataTable);
    }

    /**
     * Tampilkan rekap penyelesaian tabulasi untuk lingkup Dinas.
     */
    public function dinasPenyelesaianTabulasi(Request $request): View
    {
        return $this->renderPenyelesaianTabulasiView($request, 'Dinas');
    }

    /**
     * Tampilkan rekap penyelesaian tabulasi untuk lingkup Kecamatan.
     */
    public function kecamatanPenyelesaianTabulasi(Request $request): View
    {
        return $this->renderPenyelesaianTabulasiView($request, 'Kecamatan');
    }

    /**
     * Render view Anev Per Kode Temuan dan endpoint datatablenya.
     */
    protected function renderKodeTemuanView(Request $request, string $lingkup, AnevKodeTemuanDataTable $dataTable): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return $dataTable->toJson($request, $lingkup);
        }

        $filters = array_filter([
            'tahap' => in_array((string) $request->query('tahap', '1'), ['1', '2'], true)
                ? (string) $request->query('tahap', '1')
                : '1',
            'dari' => $request->query('dari'),
            'sampai' => $request->query('sampai'),
            'jenis_audit' => $request->query('jenis_audit'),
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return view('anev.kode-temuan', [
            'lingkup' => $lingkup,
            'activeTahap' => (int) $filters['tahap'],
            'filters' => $filters,
            'tableConfig' => $dataTable->config($lingkup, $filters),
            'chartData' => $dataTable->chartData($lingkup, $filters),
        ]);
    }

    /**
     * Render view Anev Penyelesaian Tabulasi.
     */
    protected function renderPenyelesaianTabulasiView(Request $request, string $lingkup): View
    {
        $filters = [
            'dari' => $request->query('dari'),
            'sampai' => $request->query('sampai'),
            'jenis_audit' => $request->query('jenis_audit'),
        ];

        $activeTahap = (int) $request->query('tahap', 1);
        if (! in_array($activeTahap, [1, 2], true)) {
            $activeTahap = 1;
        }

        return view('anev.penyelesaian-tabulasi', [
            'lingkup' => $lingkup,
            'activeTahap' => $activeTahap,
            'filters' => $filters,
            'tahap1' => $this->getPenyelesaianTabulasiData($lingkup, '1', $filters),
            'tahap2' => $this->getPenyelesaianTabulasiData($lingkup, '2', $filters),
        ]);
    }

    /**
     * Hitung rekap penyelesaian tabulasi per Dinas atau Kecamatan.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function getPenyelesaianTabulasiData(string $lingkup, string $tahap, array $filters = []): array
    {
        $baseData = $this->getRekapData($lingkup, $tahap, $filters);
        $emptyMetrics = $this->emptyPenyelesaianMetrics();
        $rows = collect($baseData['satker_rows'])->mapWithKeys(fn (array $row): array => [
            $row['satker'] => [
                'satker' => $row['satker'],
                ...$emptyMetrics,
                '_sub_map' => collect($row['sub_units'] ?? [])->mapWithKeys(fn (array $subUnit): array => [
                    $subUnit['nama_sub'] => [
                        'nama_sub' => $subUnit['nama_sub'],
                        ...$emptyMetrics,
                    ],
                ])->all(),
            ],
        ]);

        $query = DB::table('kka_tabulasis')
            ->whereNull('kka_tabulasis.deleted_at')
            ->join('kkas', 'kkas.id', '=', 'kka_tabulasis.kka_id')
            ->whereNull('kkas.deleted_at')
            ->join('pkas', 'pkas.id', '=', 'kkas.pka_id')
            ->whereNull('pkas.deleted_at')
            ->join('sprins', 'sprins.id', '=', 'pkas.sprin_id')
            ->whereNull('sprins.deleted_at')
            ->where('sprins.sprin_tipe', $lingkup)
            ->where('sprins.tahap', $tahap)
            ->when(! empty($filters['dari']), function ($query) use ($filters): void {
                $query->whereDate(
                    DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                    '>=',
                    $filters['dari']
                );
            })
            ->when(! empty($filters['sampai']), function ($query) use ($filters): void {
                $query->whereDate(
                    DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                    '<=',
                    $filters['sampai']
                );
            })
            ->when(! empty($filters['jenis_audit']) && $filters['jenis_audit'] !== 'Semua', function ($query) use ($filters): void {
                $query->where(function ($subQuery) use ($filters): void {
                    $subQuery->where('pkas.jenis_audit', $filters['jenis_audit'])
                        ->orWhere('pkas.jenis_audit', 'like', '%'.$filters['jenis_audit'].'%');
                });
            })
            ->leftJoin('struktur_perangkat_daerah as spd_sprin', 'spd_sprin.id', '=', 'sprins.struktur_perangkat_daerah_id')
            ->leftJoin('struktur_perangkat_daerah as spd_kka', 'spd_kka.id', '=', 'kkas.struktur_perangkat_daerah_id')
            ->leftJoin('struktur_perangkat_daerah as spd_kka_parent', 'spd_kka_parent.id', '=', 'spd_kka.parent_id')
            ->select([
                'kka_tabulasis.jenis_tabulasi',
                'kka_tabulasis.status_tinjut',
                'kka_tabulasis.tindak_lanjut',
                'kka_tabulasis.nilai_temuan',
                'pkas.sasaran_auditi',
                'spd_sprin.nama_unit as satker_sprin',
                'spd_kka.nama_unit as satker_kka',
                'spd_kka.level as spd_kka_level',
                'spd_kka_parent.nama_unit as satker_kka_parent',
            ])
            ->get();

        $incrementCounts = function (array &$counts, object $item): void {
            $hasTinjut = ! empty($item->tindak_lanjut) && trim(strip_tags((string) $item->tindak_lanjut)) !== '';
            $isSudah = in_array($item->status_tinjut, ['Sudah Ditinjut', 'Dalam Proses', 'Koreksi', 'Belum Sesuai', 'Selesai'], true) || $hasTinjut;

            $counts['total']++;
            if (! $isSudah) {
                $counts['belum']++;
            } elseif ($item->status_tinjut === 'Selesai') {
                $counts['sudah']++;
                $counts['selesai']++;
            } else {
                $counts['sudah']++;
                $counts['koreksi']++;
            }
        };

        $incrementValues = function (array &$values, object $item): void {
            $value = (float) ($item->nilai_temuan ?? 0);
            $hasTinjut = ! empty($item->tindak_lanjut) && trim(strip_tags((string) $item->tindak_lanjut)) !== '';
            $isSudah = in_array($item->status_tinjut, ['Sudah Ditinjut', 'Dalam Proses', 'Koreksi', 'Belum Sesuai', 'Selesai'], true) || $hasTinjut;

            $values['total_nilai'] += $value;
            if (! $isSudah) {
                $values['belum_nilai'] += $value;
            } elseif ($item->status_tinjut === 'Selesai') {
                $values['sudah_nilai'] += $value;
                $values['selesai_nilai'] += $value;
            } else {
                $values['sudah_nilai'] += $value;
                $values['koreksi_nilai'] += $value;
            }
        };

        foreach ($query as $item) {
            $satkerName = $this->resolveSatkerName(
                $item->satker_sprin,
                $item->satker_kka,
                $item->spd_kka_level !== null ? (int) $item->spd_kka_level : null,
                $item->satker_kka_parent,
                $item->sasaran_auditi
            );

            if (! $rows->has($satkerName)) {
                $rows->put($satkerName, [
                    'satker' => $satkerName,
                    ...$emptyMetrics,
                    '_sub_map' => [],
                ]);
            }

            $subName = 'Unit Induk';
            if (! empty($item->satker_kka) && (int) $item->spd_kka_level > 1) {
                $subName = trim((string) $item->satker_kka);
            } elseif (! empty($item->satker_kka_parent) && (int) $item->spd_kka_level > 2) {
                $subName = trim((string) $item->satker_kka_parent);
            }

            $row = $rows->get($satkerName);
            if (! isset($row['_sub_map'][$subName])) {
                $row['_sub_map'][$subName] = [
                    'nama_sub' => $subName,
                    ...$emptyMetrics,
                ];
            }

            if (! in_array($item->jenis_tabulasi, KkaTabulasi::JENIS_TABULASIS, true)) {
                continue;
            }

            $incrementCounts($row, $item);
            $incrementValues($row, $item);
            $typeKey = strtolower((string) $item->jenis_tabulasi);
            $row[$typeKey]++;
            $row[$typeKey.'_nilai'] += (float) ($item->nilai_temuan ?? 0);
            $row['_sub_map'][$subName][$typeKey]++;
            $row['_sub_map'][$subName][$typeKey.'_nilai'] += (float) ($item->nilai_temuan ?? 0);
            $incrementCounts($row['_sub_map'][$subName], $item);
            $incrementValues($row['_sub_map'][$subName], $item);
            $rows->put($satkerName, $row);
        }

        $rows = $rows->sortKeys()->values()->map(function (array $row, int $index): array {
            $row['sub_units'] = collect($row['_sub_map'])
                ->sortKeys()
                ->values()
                ->map(fn (array $subUnit, int $subIndex): array => array_merge(['no' => $subIndex + 1], $subUnit))
                ->all();
            unset($row['_sub_map']);

            return array_merge(['no' => $index + 1], $row);
        })->all();
        $total = collect($rows)->reduce(function (array $carry, array $row): array {
            foreach (array_keys($carry) as $key) {
                $carry[$key] += $row[$key];
            }

            return $carry;
        }, $emptyMetrics);

        return [
            'tahap' => $tahap,
            'tahap_roman' => $baseData['tahap_roman'],
            'date_range' => $baseData['date_range'],
            'rows' => $rows,
            'total' => $total,
        ];
    }

    /**
     * @return array<string, int|float>
     */
    protected function emptyPenyelesaianMetrics(): array
    {
        $metrics = [
            'belum' => 0,
            'sudah' => 0,
            'koreksi' => 0,
            'selesai' => 0,
            'total' => 0,
            'belum_nilai' => 0.0,
            'sudah_nilai' => 0.0,
            'koreksi_nilai' => 0.0,
            'selesai_nilai' => 0.0,
            'total_nilai' => 0.0,
        ];

        foreach (KkaTabulasi::JENIS_TABULASIS as $jenis) {
            $key = strtolower($jenis);
            $metrics[$key] = 0;
            $metrics[$key.'_nilai'] = 0.0;
        }

        return $metrics;
    }

    /**
     * Render view Anev Tabulasi Per Bidang.
     */
    protected function renderView(Request $request, string $lingkup): View
    {
        $filters = [
            'dari' => $request->query('dari'),
            'sampai' => $request->query('sampai'),
            'jenis_audit' => $request->query('jenis_audit'),
        ];

        $tahap1Data = $this->getRekapData($lingkup, '1', $filters);
        $tahap2Data = $this->getRekapData($lingkup, '2', $filters);

        $activeTahap = (int) $request->query('tahap', 1);
        if (! in_array($activeTahap, [1, 2], true)) {
            $activeTahap = 1;
        }

        return view('anev.tabulasi-bidang', [
            'lingkup' => $lingkup,
            'activeTahap' => $activeTahap,
            'filters' => $filters,
            'tahap1' => $tahap1Data,
            'tahap2' => $tahap2Data,
        ]);
    }

    /**
     * Render Anev Tabulasi Per Tipe Temuan.
     */
    protected function renderTipeTemuanView(Request $request, string $lingkup): View
    {
        $filters = [
            'dari' => $request->query('dari'),
            'sampai' => $request->query('sampai'),
            'jenis_audit' => $request->query('jenis_audit'),
        ];

        return view('anev.tabulasi-tipe-temuan', [
            'lingkup' => $lingkup,
            'activeTahap' => in_array((int) $request->query('tahap', 1), [1, 2], true)
                ? (int) $request->query('tahap', 1)
                : 1,
            'filters' => $filters,
            'tahap1' => $this->getRekapDataByTipe($lingkup, '1', $filters),
            'tahap2' => $this->getRekapDataByTipe($lingkup, '2', $filters),
        ]);
    }

    /**
     * Hitung rekapitulasi temuan berdasarkan tipe temuan untuk lingkup dan tahap tertentu.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function getRekapDataByTipe(string $lingkup, string $tahap, array $filters = []): array
    {
        $sprinDates = DB::table('sprins')
            ->whereNull('deleted_at')
            ->where('sprin_tipe', $lingkup)
            ->where('tahap', $tahap)
            ->selectRaw('MIN(tgl_mulai) as min_mulai, MAX(tgl_akhir) as max_akhir')
            ->first();

        $dateRange = '-';
        if ($sprinDates?->min_mulai && $sprinDates?->max_akhir) {
            $dateRange = $sprinDates->min_mulai.' s.d '.$sprinDates->max_akhir;
        }

        if (! empty($filters['dari']) || ! empty($filters['sampai'])) {
            $dateRange = ($filters['dari'] ?: 'Awal').' s.d '.($filters['sampai'] ?: 'Akhir');
        }

        $query = DB::table('kka_tabulasis')
            ->where('kka_tabulasis.jenis_tabulasi', 'Temuan')
            ->whereNull('kka_tabulasis.deleted_at')
            ->join('kkas', 'kkas.id', '=', 'kka_tabulasis.kka_id')
            ->whereNull('kkas.deleted_at')
            ->join('pkas', 'pkas.id', '=', 'kkas.pka_id')
            ->whereNull('pkas.deleted_at')
            ->join('sprins', 'sprins.id', '=', 'pkas.sprin_id')
            ->whereNull('sprins.deleted_at')
            ->where('sprins.sprin_tipe', $lingkup)
            ->where('sprins.tahap', $tahap)
            ->when(! empty($filters['dari']), function ($query) use ($filters): void {
                $query->whereDate(
                    DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                    '>=',
                    $filters['dari']
                );
            })
            ->when(! empty($filters['sampai']), function ($query) use ($filters): void {
                $query->whereDate(
                    DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                    '<=',
                    $filters['sampai']
                );
            })
            ->when(! empty($filters['jenis_audit']) && $filters['jenis_audit'] !== 'Semua', function ($query) use ($filters): void {
                $query->where(function ($subQuery) use ($filters): void {
                    $subQuery->where('pkas.jenis_audit', $filters['jenis_audit'])
                        ->orWhere('pkas.jenis_audit', 'like', '%'.$filters['jenis_audit'].'%');
                });
            })
            ->leftJoin('struktur_perangkat_daerah as spd_sprin', 'spd_sprin.id', '=', 'sprins.struktur_perangkat_daerah_id')
            ->leftJoin('struktur_perangkat_daerah as spd_kka', 'spd_kka.id', '=', 'kkas.struktur_perangkat_daerah_id')
            ->leftJoin('struktur_perangkat_daerah as spd_kka_parent', 'spd_kka_parent.id', '=', 'spd_kka.parent_id')
            ->select([
                'kka_tabulasis.tipe_temuan',
                'kka_tabulasis.status_tinjut',
                'kka_tabulasis.tindak_lanjut',
                'pkas.sasaran_auditi',
                'spd_sprin.nama_unit as satker_sprin',
                'spd_kka.nama_unit as satker_kka',
                'spd_kka.level as spd_kka_level',
                'spd_kka_parent.nama_unit as satker_kka_parent',
            ])
            ->get();

        $typeMap = collect(KkaTabulasi::TIPE_TEMUANS)->mapWithKeys(fn (string $type): array => [
            $type => [
                'belum' => 0,
                'sudah' => 0,
                'koreksi' => 0,
                'selesai' => 0,
                'total' => 0,
            ],
        ])->all();
        $satkerMap = [];

        foreach ($query as $item) {
            $type = in_array($item->tipe_temuan, KkaTabulasi::TIPE_TEMUANS, true)
                ? $item->tipe_temuan
                : null;
            if ($type === null) {
                continue;
            }

            $hasTinjut = ! empty($item->tindak_lanjut) && trim(strip_tags((string) $item->tindak_lanjut)) !== '';
            $isSudah = in_array($item->status_tinjut, ['Sudah Ditinjut', 'Dalam Proses', 'Koreksi', 'Belum Sesuai', 'Selesai'], true) || $hasTinjut;
            $typeMap[$type]['total']++;

            if (! $isSudah) {
                $typeMap[$type]['belum']++;
            } elseif ($item->status_tinjut === 'Selesai') {
                $typeMap[$type]['sudah']++;
                $typeMap[$type]['selesai']++;
            } else {
                $typeMap[$type]['sudah']++;
                $typeMap[$type]['koreksi']++;
            }

            $satkerName = $this->resolveSatkerName(
                $item->satker_sprin,
                $item->satker_kka,
                $item->spd_kka_level !== null ? (int) $item->spd_kka_level : null,
                $item->satker_kka_parent,
                $item->sasaran_auditi
            );
            $subName = ! empty($item->satker_kka) && (int) $item->spd_kka_level > 1
                ? trim((string) $item->satker_kka)
                : 'Unit Induk';

            if (! isset($satkerMap[$satkerName])) {
                $satkerMap[$satkerName] = array_merge(
                    ['satker' => $satkerName, 'jumlah' => 0, '_sub_map' => []],
                    collect(KkaTabulasi::TIPE_TEMUANS)->mapWithKeys(fn (string $name): array => [strtolower($name) => 0])->all()
                );
            }
            if (! isset($satkerMap[$satkerName]['_sub_map'][$subName])) {
                $satkerMap[$satkerName]['_sub_map'][$subName] = array_merge(
                    ['nama_sub' => $subName, 'jumlah' => 0],
                    collect(KkaTabulasi::TIPE_TEMUANS)->mapWithKeys(fn (string $name): array => [strtolower($name) => 0])->all()
                );
            }

            $typeKey = strtolower($type);
            $satkerMap[$satkerName][$typeKey]++;
            $satkerMap[$satkerName]['jumlah']++;
            $satkerMap[$satkerName]['_sub_map'][$subName][$typeKey]++;
            $satkerMap[$satkerName]['_sub_map'][$subName]['jumlah']++;
        }

        $rows = collect($typeMap)->map(fn (array $counts, string $type): array => array_merge(['tipe_temuan' => $type], $counts))->values()->all();
        $total = collect($typeMap)->reduce(function (array $carry, array $counts): array {
            foreach ($carry as $key => $value) {
                $carry[$key] += $counts[$key];
            }

            return $carry;
        }, ['belum' => 0, 'sudah' => 0, 'koreksi' => 0, 'selesai' => 0, 'total' => 0]);

        ksort($satkerMap);
        $satkerRows = [];
        $satkerTotal = array_merge(
            ['jumlah' => 0],
            collect(KkaTabulasi::TIPE_TEMUANS)->mapWithKeys(fn (string $name): array => [strtolower($name) => 0])->all()
        );

        foreach ($satkerMap as $index => $satker) {
            $subUnits = [];
            foreach ($satker['_sub_map'] as $subIndex => $subUnit) {
                $subUnits[] = array_merge(['no' => count($subUnits) + 1], $subUnit);
            }
            unset($satker['_sub_map']);
            $satkerRows[] = array_merge(['no' => count($satkerRows) + 1], $satker, ['sub_units' => $subUnits]);

            foreach ($satkerTotal as $key => $value) {
                $satkerTotal[$key] += $satker[$key];
            }
        }

        return [
            'tahap' => $tahap,
            'tahap_roman' => match ($tahap) {
                '1' => 'TAHAP I',
                '2' => 'TAHAP II',
                default => 'TAHAP '.$tahap,
            },
            'date_range' => $dateRange,
            'rows' => $rows,
            'total' => $total,
            'satker_rows' => $satkerRows,
            'satker_total' => $satkerTotal,
        ];
    }

    /**
     * Hitung rekapitulasi jumlah temuan per bidang untuk lingkup dan tahap tertentu.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     tahap: string,
     *     tahap_roman: string,
     *     date_range: string,
     *     rows: list<array{bidang: string, belum: int, sudah: int, koreksi: int, belum_selesai: int, selesai: int, total: int}>,
     *     total: array{belum: int, sudah: int, koreksi: int, belum_selesai: int, selesai: int, total: int},
     *     satker_rows: list<array<string, mixed>>,
     *     satker_total: array{opsnal: int, sdm: int, logistik: int, garkeu: int, jumlah: int}
     * }
     */
    protected function getRekapData(string $lingkup, string $tahap, array $filters = []): array
    {
        // 1. Rentang tanggal dari Sprin
        $sprinDates = DB::table('sprins')
            ->whereNull('deleted_at')
            ->where('sprin_tipe', $lingkup)
            ->where('tahap', $tahap)
            ->selectRaw('MIN(tgl_mulai) as min_mulai, MAX(tgl_akhir) as max_akhir')
            ->first();

        $dateRange = '-';
        if ($sprinDates && $sprinDates->min_mulai && $sprinDates->max_akhir) {
            $minMulai = Carbon::parse($sprinDates->min_mulai)->format('Y-m-d');
            $maxAkhir = Carbon::parse($sprinDates->max_akhir)->format('Y-m-d');
            $dateRange = "{$minMulai} s.d {$maxAkhir}";
        }

        if (! empty($filters['dari']) || ! empty($filters['sampai'])) {
            $dateRange = ($filters['dari'] ?: 'Awal').' s.d '.($filters['sampai'] ?: 'Akhir');
        }

        // 2. Ambil master semua Dinas atau Kecamatan sesuai lingkup
        $masterQuery = StrukturPerangkatDaerah::query()->where('level', 1);
        if ($lingkup === 'Kecamatan') {
            $masterQuery->where('jenis_unit', 'Kecamatan');
        } else {
            $masterQuery->whereIn('jenis_unit', ['Dinas', 'Badan', 'Inspektorat', 'Sekretariat Daerah', 'Sekretariat DPRD', 'Staf Ahli']);
        }
        $masterSatkers = $masterQuery->orderBy('nama_unit')->get(['id', 'nama_unit']);
        $masterIds = $masterSatkers->pluck('id')->all();

        // Ambil sub unit (level 2) untuk seluruh master satker
        $allSubUnits = StrukturPerangkatDaerah::query()
            ->whereIn('parent_id', $masterIds)
            ->whereNull('deleted_at')
            ->orderBy('nama_unit')
            ->get(['id', 'parent_id', 'nama_unit', 'jenis_unit', 'level']);

        $subsByParent = $allSubUnits->groupBy('parent_id');

        $satkerMap = [];
        foreach ($masterSatkers as $unit) {
            $sName = trim((string) $unit->nama_unit);
            $subMap = [];
            if (isset($subsByParent[$unit->id])) {
                foreach ($subsByParent[$unit->id] as $child) {
                    $cName = trim((string) $child->nama_unit);
                    $subMap[$cName] = [
                        'id' => $child->id,
                        'nama_sub' => $cName,
                        'opsnal' => 0,
                        'operasional' => 0,
                        'sdm' => 0,
                        'sumber_daya_manusia' => 0,
                        'logistik' => 0,
                        'garkeu' => 0,
                        'manajemen_anggaran_dan_keuangan' => 0,
                        'jumlah' => 0,
                    ];
                }
            }

            $satkerMap[$sName] = [
                'id' => $unit->id,
                'satker' => $sName,
                'opsnal' => 0,
                'operasional' => 0,
                'sdm' => 0,
                'sumber_daya_manusia' => 0,
                'logistik' => 0,
                'garkeu' => 0,
                'manajemen_anggaran_dan_keuangan' => 0,
                'jumlah' => 0,
                '_sub_map' => $subMap,
            ];
        }

        // Pastikan satker dari Sprin juga terdaftar jika ada yang belum tercakup
        $sprinList = DB::table('sprins')
            ->whereNull('sprins.deleted_at')
            ->where('sprins.sprin_tipe', $lingkup)
            ->where('sprins.tahap', $tahap)
            ->leftJoin('struktur_perangkat_daerah as spd_sprin', 'spd_sprin.id', '=', 'sprins.struktur_perangkat_daerah_id')
            ->select([
                'sprins.id',
                'sprins.struktur_perangkat_daerah_id',
                'spd_sprin.nama_unit as satker_sprin',
            ])
            ->get();

        foreach ($sprinList as $sprin) {
            $sName = $sprin->satker_sprin ? trim((string) $sprin->satker_sprin) : null;
            if ($sName && ! isset($satkerMap[$sName])) {
                $satkerMap[$sName] = [
                    'id' => $sprin->struktur_perangkat_daerah_id,
                    'satker' => $sName,
                    'opsnal' => 0,
                    'operasional' => 0,
                    'sdm' => 0,
                    'sumber_daya_manusia' => 0,
                    'logistik' => 0,
                    'garkeu' => 0,
                    'manajemen_anggaran_dan_keuangan' => 0,
                    'jumlah' => 0,
                    '_sub_map' => [],
                ];
            }
        }

        // 3. Query tabulasi temuan
        $tabulasiQuery = DB::table('kka_tabulasis')
            ->where('kka_tabulasis.jenis_tabulasi', 'Temuan')
            ->whereNull('kka_tabulasis.deleted_at')
            ->join('kkas', 'kkas.id', '=', 'kka_tabulasis.kka_id')
            ->whereNull('kkas.deleted_at')
            ->join('pkas', 'pkas.id', '=', 'kkas.pka_id')
            ->whereNull('pkas.deleted_at')
            ->join('sprins', 'sprins.id', '=', 'pkas.sprin_id')
            ->whereNull('sprins.deleted_at')
            ->where('sprins.sprin_tipe', $lingkup)
            ->where('sprins.tahap', $tahap);

        // Filter tanggal pembuatan KKA (Dari)
        if (! empty($filters['dari'])) {
            $tabulasiQuery->whereDate(
                DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                '>=',
                $filters['dari']
            );
        }

        // Filter tanggal pembuatan KKA (Sampai)
        if (! empty($filters['sampai'])) {
            $tabulasiQuery->whereDate(
                DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                '<=',
                $filters['sampai']
            );
        }

        // Filter jenis audit
        if (! empty($filters['jenis_audit']) && $filters['jenis_audit'] !== 'Semua') {
            $jenis = $filters['jenis_audit'];
            $tabulasiQuery->where(function ($q) use ($jenis) {
                $q->where('pkas.jenis_audit', $jenis)
                    ->orWhere('pkas.jenis_audit', 'like', "%{$jenis}%");
            });
        }

        $tabulasis = $tabulasiQuery
            ->leftJoin('struktur_perangkat_daerah as spd_sprin', 'spd_sprin.id', '=', 'sprins.struktur_perangkat_daerah_id')
            ->leftJoin('struktur_perangkat_daerah as spd_kka', 'spd_kka.id', '=', 'kkas.struktur_perangkat_daerah_id')
            ->leftJoin('struktur_perangkat_daerah as spd_kka_parent', 'spd_kka_parent.id', '=', 'spd_kka.parent_id')
            ->select([
                'kka_tabulasis.id',
                'kka_tabulasis.status_tinjut',
                'kka_tabulasis.tindak_lanjut',
                'pkas.bidang',
                'pkas.sasaran_auditi',
                'spd_sprin.nama_unit as satker_sprin',
                'spd_kka.nama_unit as satker_kka',
                'spd_kka.level as spd_kka_level',
                'spd_kka_parent.nama_unit as satker_kka_parent',
            ])
            ->get();

        // 4. Mapping 4 Bidang standar (Nama Asli Sesuai PKA)
        $bidangMap = [
            'Operasional' => ['belum' => 0, 'sudah' => 0, 'koreksi' => 0, 'belum_selesai' => 0, 'selesai' => 0, 'total' => 0],
            'Sumber Daya Manusia' => ['belum' => 0, 'sudah' => 0, 'koreksi' => 0, 'belum_selesai' => 0, 'selesai' => 0, 'total' => 0],
            'Logistik' => ['belum' => 0, 'sudah' => 0, 'koreksi' => 0, 'belum_selesai' => 0, 'selesai' => 0, 'total' => 0],
            'Manajemen Anggaran dan Keuangan' => ['belum' => 0, 'sudah' => 0, 'koreksi' => 0, 'belum_selesai' => 0, 'selesai' => 0, 'total' => 0],
        ];

        foreach ($tabulasis as $t) {
            $key = $this->normalizeBidang((string) $t->bidang);
            if (! isset($bidangMap[$key])) {
                $bidangMap[$key] = ['belum' => 0, 'sudah' => 0, 'koreksi' => 0, 'belum_selesai' => 0, 'selesai' => 0, 'total' => 0];
            }

            $isSudah = in_array($t->status_tinjut, ['Sudah Ditinjut', 'Dalam Proses', 'Koreksi', 'Belum Sesuai', 'Selesai'], true)
                || (! empty($t->tindak_lanjut) && trim(strip_tags((string) $t->tindak_lanjut)) !== '');

            $bidangMap[$key]['total']++;

            if ($isSudah) {
                $bidangMap[$key]['sudah']++;
                if ($t->status_tinjut === 'Selesai') {
                    $bidangMap[$key]['selesai']++;
                } else {
                    $bidangMap[$key]['koreksi']++;
                    $bidangMap[$key]['belum_selesai']++;
                }
            } else {
                $bidangMap[$key]['belum']++;
            }

            // Hitung ke Satker
            $satkerName = $this->resolveSatkerName(
                $t->satker_sprin,
                $t->satker_kka,
                $t->spd_kka_level !== null ? (int) $t->spd_kka_level : null,
                $t->satker_kka_parent,
                $t->sasaran_auditi
            );

            if (! isset($satkerMap[$satkerName])) {
                $satkerMap[$satkerName] = [
                    'id' => null,
                    'satker' => $satkerName,
                    'opsnal' => 0,
                    'sdm' => 0,
                    'logistik' => 0,
                    'garkeu' => 0,
                    'jumlah' => 0,
                    '_sub_map' => [],
                ];
            }

            // Tentukan sub unit untuk temuan ini
            $subName = 'Unit Induk';
            if (! empty($t->satker_kka) && (int) $t->spd_kka_level > 1) {
                $subName = trim((string) $t->satker_kka);
            } elseif (! empty($t->satker_kka_parent) && (int) $t->spd_kka_level > 2) {
                $subName = trim((string) $t->satker_kka_parent);
            }

            if (! isset($satkerMap[$satkerName]['_sub_map'][$subName])) {
                $satkerMap[$satkerName]['_sub_map'][$subName] = [
                    'id' => null,
                    'nama_sub' => $subName,
                    'opsnal' => 0,
                    'operasional' => 0,
                    'sdm' => 0,
                    'sumber_daya_manusia' => 0,
                    'logistik' => 0,
                    'garkeu' => 0,
                    'manajemen_anggaran_dan_keuangan' => 0,
                    'jumlah' => 0,
                ];
            }

            match ($key) {
                'Operasional' => [
                    $satkerMap[$satkerName]['opsnal']++,
                    $satkerMap[$satkerName]['operasional']++,
                    $satkerMap[$satkerName]['_sub_map'][$subName]['opsnal']++,
                    $satkerMap[$satkerName]['_sub_map'][$subName]['operasional']++,
                ],
                'Sumber Daya Manusia' => [
                    $satkerMap[$satkerName]['sdm']++,
                    $satkerMap[$satkerName]['sumber_daya_manusia']++,
                    $satkerMap[$satkerName]['_sub_map'][$subName]['sdm']++,
                    $satkerMap[$satkerName]['_sub_map'][$subName]['sumber_daya_manusia']++,
                ],
                'Logistik' => [
                    $satkerMap[$satkerName]['logistik']++,
                    $satkerMap[$satkerName]['_sub_map'][$subName]['logistik']++,
                ],
                'Manajemen Anggaran dan Keuangan' => [
                    $satkerMap[$satkerName]['garkeu']++,
                    $satkerMap[$satkerName]['manajemen_anggaran_dan_keuangan']++,
                    $satkerMap[$satkerName]['_sub_map'][$subName]['garkeu']++,
                    $satkerMap[$satkerName]['_sub_map'][$subName]['manajemen_anggaran_dan_keuangan']++,
                ],
                default => null,
            };
            $satkerMap[$satkerName]['jumlah']++;
            $satkerMap[$satkerName]['_sub_map'][$subName]['jumlah']++;
        }

        $rows = [];
        $total = ['belum' => 0, 'sudah' => 0, 'koreksi' => 0, 'belum_selesai' => 0, 'selesai' => 0, 'total' => 0];

        foreach ($bidangMap as $bName => $counts) {
            $rows[] = array_merge(['bidang' => $bName], $counts);
            $total['belum'] += $counts['belum'];
            $total['sudah'] += $counts['sudah'];
            $total['koreksi'] += $counts['koreksi'];
            $total['belum_selesai'] += $counts['belum_selesai'];
            $total['selesai'] += $counts['selesai'];
            $total['total'] += $counts['total'];
        }

        // Satker Rows & Total
        ksort($satkerMap);
        $satkerRows = [];
        $satkerTotal = [
            'opsnal' => 0,
            'operasional' => 0,
            'sdm' => 0,
            'sumber_daya_manusia' => 0,
            'logistik' => 0,
            'garkeu' => 0,
            'manajemen_anggaran_dan_keuangan' => 0,
            'jumlah' => 0,
        ];

        $no = 1;
        foreach ($satkerMap as $sCounts) {
            $subMap = $sCounts['_sub_map'] ?? [];
            unset($sCounts['_sub_map']);

            ksort($subMap);
            $subRows = [];
            $subNo = 1;
            foreach ($subMap as $subCounts) {
                $subRows[] = array_merge(['no' => $subNo++], $subCounts);
            }

            if (empty($subRows)) {
                $subRows[] = [
                    'no' => 1,
                    'nama_sub' => 'Unit Induk',
                    'opsnal' => $sCounts['opsnal'],
                    'operasional' => $sCounts['operasional'],
                    'sdm' => $sCounts['sdm'],
                    'sumber_daya_manusia' => $sCounts['sumber_daya_manusia'],
                    'logistik' => $sCounts['logistik'],
                    'garkeu' => $sCounts['garkeu'],
                    'manajemen_anggaran_dan_keuangan' => $sCounts['manajemen_anggaran_dan_keuangan'],
                    'jumlah' => $sCounts['jumlah'],
                ];
            }

            $satkerRows[] = array_merge(['no' => $no++], $sCounts, ['sub_units' => $subRows]);
            $satkerTotal['opsnal'] += $sCounts['opsnal'];
            $satkerTotal['operasional'] += $sCounts['operasional'];
            $satkerTotal['sdm'] += $sCounts['sdm'];
            $satkerTotal['sumber_daya_manusia'] += $sCounts['sumber_daya_manusia'];
            $satkerTotal['logistik'] += $sCounts['logistik'];
            $satkerTotal['garkeu'] += $sCounts['garkeu'];
            $satkerTotal['manajemen_anggaran_dan_keuangan'] += $sCounts['manajemen_anggaran_dan_keuangan'];
            $satkerTotal['jumlah'] += $sCounts['jumlah'];
        }

        $tahapRoman = match ((string) $tahap) {
            '1' => 'TAHAP I',
            '2' => 'TAHAP II',
            '3' => 'TAHAP III',
            default => 'TAHAP '.$tahap,
        };

        return [
            'tahap' => $tahap,
            'tahap_roman' => $tahapRoman,
            'date_range' => $dateRange,
            'rows' => $rows,
            'total' => $total,
            'satker_rows' => $satkerRows,
            'satker_total' => $satkerTotal,
        ];
    }

    /**
     * Normalisasi nama bidang ke 4 kategori standar (menggunakan nama asli sesuai PKA).
     */
    protected function normalizeBidang(string $bidang): string
    {
        $upper = strtoupper(trim($bidang));

        if (str_contains($upper, 'OPERASIONAL') || str_contains($upper, 'OPSNAL')) {
            return 'Operasional';
        }

        if (str_contains($upper, 'SUMBER DAYA MANUSIA') || str_contains($upper, 'SDM')) {
            return 'Sumber Daya Manusia';
        }

        if (str_contains($upper, 'LOGISTIK') || str_contains($upper, 'LOG')) {
            return 'Logistik';
        }

        if (str_contains($upper, 'ANGGARAN') || str_contains($upper, 'KEUANGAN') || str_contains($upper, 'GARKEU')) {
            return 'Manajemen Anggaran dan Keuangan';
        }

        return ! empty($bidang) ? trim($bidang) : 'Operasional';
    }

    /**
     * Tentukan nama Satker (Dinas / Kecamatan) berdasarkan data Sprin / KKA / PKA.
     */
    protected function resolveSatkerName(?string $satkerSprin, ?string $satkerKka, ?int $kkaLevel, ?string $satkerKkaParent, ?string $sasaranAuditi): string
    {
        if (! empty($satkerSprin)) {
            return trim($satkerSprin);
        }

        if (! empty($satkerKka) && ($kkaLevel === 1 || empty($satkerKkaParent))) {
            return trim($satkerKka);
        }

        if (! empty($satkerKkaParent)) {
            return trim($satkerKkaParent);
        }

        if (! empty($satkerKka)) {
            return trim($satkerKka);
        }

        if (! empty($sasaranAuditi)) {
            return trim($sasaranAuditi);
        }

        return 'Satker Lainnya';
    }
}
