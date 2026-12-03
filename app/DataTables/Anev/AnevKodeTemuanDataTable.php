<?php

namespace App\DataTables\Anev;

use App\Models\Kode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class AnevKodeTemuanDataTable
{
    /**
     * @return list<array<string, mixed>>
     */
    public function columns(): array
    {
        return [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'label' => 'NO', 'sortable' => false, 'searchable' => false, 'align' => 'center', 'width' => 'w-16'],
            ['data' => 'kode', 'name' => 'kodes.kode', 'label' => 'KODE TEMUAN', 'sortable' => true, 'searchable' => true, 'width' => 'w-40'],
            ['data' => 'nama', 'name' => 'kodes.nama', 'label' => 'DESKRIPSI KODE TEMUAN', 'sortable' => true, 'searchable' => true],
            ['data' => 'temuan_count', 'name' => 'temuan_count', 'label' => 'JUMLAH TEMUAN', 'sortable' => true, 'searchable' => false, 'align' => 'center', 'width' => 'w-40'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function config(string $lingkup, array $filters): array
    {
        $routeName = strtolower($lingkup) === 'kecamatan'
            ? 'anev.kecamatan.kode-temuan'
            : 'anev.dinas.kode-temuan';

        return [
            'indexUrl' => route($routeName),
            'filters' => $filters,
            'columns' => $this->columns(),
            'defaultSortCol' => 1,
            'defaultSortDir' => 'asc',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{kode: string, nama: string, jumlah: int}>
     */
    public function chartData(string $lingkup, array $filters): array
    {
        $lingkup = ucfirst(strtolower($lingkup));
        $tahap = in_array((string) ($filters['tahap'] ?? '1'), ['1', '2'], true)
            ? (string) ($filters['tahap'] ?? '1')
            : '1';
        $codes = collect(range(1, 10))->map(fn (int $code): string => str_pad((string) $code, 2, '0', STR_PAD_LEFT))->all();

        $countQuery = DB::table('kka_tabulasis')
            ->join('kodes', 'kodes.id', '=', 'kka_tabulasis.kode_temuan_id')
            ->join('kkas', 'kkas.id', '=', 'kka_tabulasis.kka_id')
            ->join('pkas', 'pkas.id', '=', 'kkas.pka_id')
            ->join('sprins', 'sprins.id', '=', 'pkas.sprin_id')
            ->where('kka_tabulasis.jenis_tabulasi', 'Temuan')
            ->where('kodes.jenis', Kode::JENIS_TEMUAN)
            ->whereIn('kodes.kode', $codes)
            ->whereNull('kka_tabulasis.deleted_at')
            ->whereNull('kkas.deleted_at')
            ->whereNull('pkas.deleted_at')
            ->whereNull('sprins.deleted_at')
            ->where('sprins.sprin_tipe', $lingkup)
            ->where('sprins.tahap', $tahap);

        if (! empty($filters['dari'])) {
            $countQuery->whereDate(
                DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                '>=',
                $filters['dari']
            );
        }

        if (! empty($filters['sampai'])) {
            $countQuery->whereDate(
                DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                '<=',
                $filters['sampai']
            );
        }

        if (! empty($filters['jenis_audit']) && $filters['jenis_audit'] !== 'Semua') {
            $countQuery->where(function ($query) use ($filters): void {
                $query->where('pkas.jenis_audit', $filters['jenis_audit'])
                    ->orWhere('pkas.jenis_audit', 'like', '%'.$filters['jenis_audit'].'%');
            });
        }

        $counts = $countQuery
            ->select('kodes.kode')
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy('kodes.kode')
            ->pluck('jumlah', 'kodes.kode');
        $names = Kode::query()
            ->where('jenis', Kode::JENIS_TEMUAN)
            ->whereIn('kode', $codes)
            ->pluck('nama', 'kode');

        return collect($codes)->map(fn (string $code): array => [
            'kode' => $code,
            'nama' => (string) ($names[$code] ?? ''),
            'jumlah' => (int) ($counts[$code] ?? 0),
        ])->all();
    }

    public function toJson(Request $request, string $lingkup): JsonResponse
    {
        $lingkup = ucfirst(strtolower($lingkup));
        $tahap = in_array((string) $request->query('tahap', '1'), ['1', '2'], true)
            ? (string) $request->query('tahap', '1')
            : '1';
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $jenisAudit = $request->query('jenis_audit');

        $countQuery = DB::table('kka_tabulasis')
            ->join('kkas', 'kkas.id', '=', 'kka_tabulasis.kka_id')
            ->join('pkas', 'pkas.id', '=', 'kkas.pka_id')
            ->join('sprins', 'sprins.id', '=', 'pkas.sprin_id')
            ->whereColumn('kka_tabulasis.kode_temuan_id', 'kodes.id')
            ->where('kka_tabulasis.jenis_tabulasi', 'Temuan')
            ->whereNull('kka_tabulasis.deleted_at')
            ->whereNull('kkas.deleted_at')
            ->whereNull('pkas.deleted_at')
            ->whereNull('sprins.deleted_at')
            ->where('sprins.sprin_tipe', $lingkup)
            ->where('sprins.tahap', $tahap);

        if (! empty($dari)) {
            $countQuery->whereDate(
                DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                '>=',
                $dari
            );
        }

        if (! empty($sampai)) {
            $countQuery->whereDate(
                DB::raw('COALESCE(kkas.tanggal_dibuat, kkas.tanggal_kka, kkas.created_at)'),
                '<=',
                $sampai
            );
        }

        if (! empty($jenisAudit) && $jenisAudit !== 'Semua') {
            $countQuery->where(function ($query) use ($jenisAudit): void {
                $query->where('pkas.jenis_audit', $jenisAudit)
                    ->orWhere('pkas.jenis_audit', 'like', "%{$jenisAudit}%");
            });
        }

        $query = Kode::query()
            ->select('kodes.*')
            ->where('kodes.jenis', Kode::JENIS_TEMUAN)
            ->selectSub($countQuery->selectRaw('count(*)'), 'temuan_count');

        $traceQuery = array_filter([
            'tahap' => $tahap,
            'dari' => $dari,
            'sampai' => $sampai,
            'jenis_audit' => $jenisAudit,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('trace_url', function (Kode $kode) use ($lingkup, $traceQuery): string {
                return route('anev.trace', array_merge(
                    ['lingkup' => strtolower($lingkup)],
                    $traceQuery,
                    ['kode_temuan_id' => $kode->id],
                ));
            })
            ->toJson();
    }
}
