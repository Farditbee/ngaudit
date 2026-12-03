<?php

namespace App\Http\Controllers\Anev;

use App\Http\Controllers\Controller;
use App\Models\KkaTabulasi;
use App\Models\Kode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnevTraceController extends Controller
{
    /**
     * Tampilkan halaman Trace Data Anev untuk temuan audit per satker dan bidang.
     */
    public function trace(Request $request, string $lingkup): View
    {
        $data = $this->getTraceData($request, $lingkup);

        return view('anev.trace-temuan', $data);
    }

    /**
     * Tampilkan halaman Cetak Tabulasi Temuan Audit sesuai format resmi.
     */
    public function print(Request $request, string $lingkup): View
    {
        $data = $this->getTraceData($request, $lingkup);

        return view('anev.print-tabulasi', $data);
    }

    /**
     * Ambil data trace dan tabulasi temuan yang telah difilter.
     */
    protected function getTraceData(Request $request, string $lingkup): array
    {
        $lingkup = ucfirst(strtolower($lingkup));
        if (! in_array($lingkup, ['Dinas', 'Kecamatan'], true)) {
            $lingkup = 'Dinas';
        }

        $tahap = (string) $request->query('tahap', '1');
        $satkerFilter = $request->query('satker');
        $subUnitFilter = $request->query('sub_unit');
        $bidangFilter = $request->query('bidang');
        $tipeTemuanFilter = $request->query('tipe_temuan');
        $jenisTabulasiFilter = $request->query('jenis_tabulasi');
        $jenisTabulasi = in_array($jenisTabulasiFilter, KkaTabulasi::JENIS_TABULASIS, true)
            ? $jenisTabulasiFilter
            : 'Temuan';
        $statusFilter = $request->query('status_tinjut');
        $kodeTemuanId = (int) $request->query(
            'kode_temuan_id',
            $request->query('amp;kode_temuan_id', 0)
        );
        $dariFilter = $request->query('dari');
        $sampaiFilter = $request->query('sampai');
        $jenisAuditFilter = $request->query('jenis_audit');

        // Rentang tanggal dari Sprin
        $sprinDates = DB::table('sprins')
            ->whereNull('deleted_at')
            ->where('sprin_tipe', $lingkup)
            ->where('tahap', $tahap)
            ->selectRaw('MIN(tgl_mulai) as min_mulai, MAX(tgl_akhir) as max_akhir')
            ->first();

        Carbon::setLocale('id');

        $dateRange = '-';
        $periodeFormatted = '-';
        if ($sprinDates && $sprinDates->min_mulai && $sprinDates->max_akhir) {
            $minMulai = Carbon::parse($sprinDates->min_mulai)->format('Y-m-d');
            $maxAkhir = Carbon::parse($sprinDates->max_akhir)->format('Y-m-d');
            $dateRange = "{$minMulai} s.d {$maxAkhir}";

            $minFormatted = Carbon::parse($sprinDates->min_mulai)->translatedFormat('j F Y');
            $maxFormatted = Carbon::parse($sprinDates->max_akhir)->translatedFormat('j F Y');
            $periodeFormatted = "{$minFormatted} s.d {$maxFormatted}";
        }

        if (! empty($dariFilter) || ! empty($sampaiFilter)) {
            $dateRange = ($dariFilter ?: 'Awal').' s.d '.($sampaiFilter ?: 'Akhir');
            $minFormatted = ! empty($dariFilter) ? Carbon::parse($dariFilter)->translatedFormat('j F Y') : 'Awal';
            $maxFormatted = ! empty($sampaiFilter) ? Carbon::parse($sampaiFilter)->translatedFormat('j F Y') : 'Akhir';
            $periodeFormatted = "{$minFormatted} s.d {$maxFormatted}";
        }

        // Tentukan Tahun Anggaran (T.A)
        $tahun = date('Y');
        if (! empty($sampaiFilter)) {
            $tahun = Carbon::parse($sampaiFilter)->format('Y');
        } elseif ($sprinDates && $sprinDates->max_akhir) {
            $tahun = Carbon::parse($sprinDates->max_akhir)->format('Y');
        }

        // Query KkaTabulasi temuan
        $query = KkaTabulasi::query()
            ->where('kka_tabulasis.jenis_tabulasi', $jenisTabulasi)
            ->whereNull('kka_tabulasis.deleted_at')
            ->when($kodeTemuanId > 0, function ($query) use ($kodeTemuanId): void {
                $query->where('kka_tabulasis.kode_temuan_id', $kodeTemuanId);
            })
            ->when(in_array($tipeTemuanFilter, KkaTabulasi::TIPE_TEMUANS, true), function ($query) use ($tipeTemuanFilter): void {
                $query->where('kka_tabulasis.tipe_temuan', $tipeTemuanFilter);
            })
            ->whereHas('kka', function ($qKka) use ($lingkup, $tahap, $dariFilter, $sampaiFilter, $jenisAuditFilter) {
                $qKka->whereNull('deleted_at');

                if (! empty($dariFilter)) {
                    $qKka->whereDate(
                        DB::raw('COALESCE(tanggal_dibuat, tanggal_kka, created_at)'),
                        '>=',
                        $dariFilter
                    );
                }
                if (! empty($sampaiFilter)) {
                    $qKka->whereDate(
                        DB::raw('COALESCE(tanggal_dibuat, tanggal_kka, created_at)'),
                        '<=',
                        $sampaiFilter
                    );
                }

                $qKka->whereHas('pka', function ($qPka) use ($lingkup, $tahap, $jenisAuditFilter) {
                    $qPka->whereNull('deleted_at');

                    if (! empty($jenisAuditFilter) && $jenisAuditFilter !== 'Semua') {
                        $qPka->where(function ($q) use ($jenisAuditFilter) {
                            $q->where('jenis_audit', $jenisAuditFilter)
                                ->orWhere('jenis_audit', 'like', "%{$jenisAuditFilter}%");
                        });
                    }

                    $qPka->whereHas('sprin', function ($qSprin) use ($lingkup, $tahap) {
                        $qSprin->whereNull('deleted_at')
                            ->where('sprin_tipe', $lingkup)
                            ->where('tahap', $tahap);
                    });
                });
            })
            ->with([
                'kka.pka.sprin.strukturPerangkatDaerah',
                'kka.auditeePerangkatDaerah.parent',
                'kka.dibuatOleh',
                'auditor',
                'kodeTemuan',
                'subKodeTemuan',
                'kriteria',
                'kodeSebab',
                'subKodeSebab',
                'kodeAkibat',
                'subKodeAkibat',
                'kodeRekomendasi',
                'subKodeRekomendasi',
                'lampirans',
            ]);

        $rawResults = $query->orderBy('id', 'asc')->get();

        // Filter in memory for exact satker, sub_unit, bidang, and status
        $normalizedBidangTarget = (! empty($bidangFilter) && strtoupper($bidangFilter) !== 'SEMUA')
            ? $this->normalizeBidang((string) $bidangFilter)
            : null;

        $filtered = $rawResults->filter(function (KkaTabulasi $t) use ($kodeTemuanId, $tipeTemuanFilter, $jenisTabulasiFilter, $satkerFilter, $subUnitFilter, $normalizedBidangTarget, $statusFilter) {
            if ($kodeTemuanId > 0 && (int) $t->kode_temuan_id !== $kodeTemuanId) {
                return false;
            }
            if (in_array($tipeTemuanFilter, KkaTabulasi::TIPE_TEMUANS, true) && $t->tipe_temuan !== $tipeTemuanFilter) {
                return false;
            }
            if (in_array($jenisTabulasiFilter, KkaTabulasi::JENIS_TABULASIS, true) && $t->jenis_tabulasi !== $jenisTabulasiFilter) {
                return false;
            }

            $sprinSatker = $t->kka?->pka?->sprin?->strukturPerangkatDaerah?->nama_unit;
            $kkaSatker = $t->kka?->auditeePerangkatDaerah?->nama_unit;
            $kkaParent = $t->kka?->auditeePerangkatDaerah?->parent?->nama_unit;
            $kkaLevel = (int) ($t->kka?->auditeePerangkatDaerah?->level ?? 1);

            // Tentukan satker induk & sub-unit
            $resolvedSatker = ! empty($sprinSatker) ? trim($sprinSatker) : (! empty($kkaParent) ? trim($kkaParent) : trim((string) $kkaSatker));
            $resolvedSub = 'Unit Induk';
            if (! empty($kkaSatker) && $kkaLevel > 1) {
                $resolvedSub = trim($kkaSatker);
            }

            // Filter Satker
            if (! empty($satkerFilter) && strtoupper($satkerFilter) !== 'SEMUA') {
                if (stripos($resolvedSatker, $satkerFilter) === false && stripos($resolvedSub, $satkerFilter) === false) {
                    return false;
                }
            }

            // Filter Sub Unit
            if (! empty($subUnitFilter) && strtoupper($subUnitFilter) !== 'SEMUA') {
                if (stripos($resolvedSub, $subUnitFilter) === false) {
                    return false;
                }
            }

            // Filter Bidang
            if ($normalizedBidangTarget !== null) {
                $itemBidang = $this->normalizeBidang((string) ($t->bidang ?: $t->kka?->pka?->bidang));
                if ($itemBidang !== $normalizedBidangTarget) {
                    return false;
                }
            }

            // Filter Status
            if (! empty($statusFilter) && strtoupper($statusFilter) !== 'SEMUA') {
                $st = (string) $t->status_tinjut;
                $hasTinjut = ! empty($t->tindak_lanjut) && trim(strip_tags((string) $t->tindak_lanjut)) !== '';
                $isSudah = in_array($st, ['Sudah Ditinjut', 'Dalam Proses', 'Koreksi', 'Belum Sesuai', 'Selesai'], true) || $hasTinjut;

                if (in_array($statusFilter, ['Belum', 'Belum Ditinjut'], true)) {
                    if ($isSudah) {
                        return false;
                    }
                } elseif (in_array($statusFilter, ['Sudah', 'Sudah Ditinjut'], true)) {
                    if (! $isSudah) {
                        return false;
                    }
                } elseif (in_array($statusFilter, ['Koreksi', 'Belum Selesai'], true)) {
                    if (! $isSudah || $st === 'Selesai') {
                        return false;
                    }
                } elseif ($statusFilter === 'Selesai') {
                    if (! $isSudah || $st !== 'Selesai') {
                        return false;
                    }
                }
            }

            return true;
        });

        // Hitung total nilai temuan
        $totalNilai = $filtered->sum(function ($item) {
            return (float) ($item->nilai_temuan ?? 0);
        });

        // Ambil daftar unik Satker & Sub-Unit
        $satkerOptions = $rawResults->map(function ($t) {
            $sprinSatker = $t->kka?->pka?->sprin?->strukturPerangkatDaerah?->nama_unit;
            $kkaParent = $t->kka?->auditeePerangkatDaerah?->parent?->nama_unit;
            $kkaSatker = $t->kka?->auditeePerangkatDaerah?->nama_unit;

            return ! empty($sprinSatker) ? trim($sprinSatker) : (! empty($kkaParent) ? trim($kkaParent) : trim((string) $kkaSatker));
        })->filter()->unique()->sort()->values()->all();

        $bidangDisplay = ! empty($bidangFilter) && strtoupper($bidangFilter) !== 'SEMUA'
            ? $this->normalizeBidang((string) $bidangFilter)
            : 'SEMUA';

        $kodeTemuanDisplay = $kodeTemuanId > 0
            ? Kode::query()
                ->where('jenis', Kode::JENIS_TEMUAN)
                ->find($kodeTemuanId)?->label()
            : null;

        $auditiDisplay = ! empty($satkerFilter) && strtoupper($satkerFilter) !== 'SEMUA'
            ? trim($satkerFilter)
            : 'SEMUA';
        if (! empty($subUnitFilter) && strtoupper($subUnitFilter) !== 'SEMUA') {
            $auditiDisplay .= ' - '.trim($subUnitFilter);
        }

        return [
            'lingkup' => $lingkup,
            'tahap' => $tahap,
            'dateRange' => $dateRange,
            'periodeFormatted' => $periodeFormatted,
            'tahun' => $tahun,
            'satkerFilter' => $satkerFilter,
            'subUnitFilter' => $subUnitFilter,
            'bidangFilter' => $bidangFilter,
            'tipeTemuanFilter' => $tipeTemuanFilter,
            'statusFilter' => $statusFilter,
            'kodeTemuanFilter' => $kodeTemuanId > 0 ? $kodeTemuanId : null,
            'kodeTemuanDisplay' => $kodeTemuanDisplay,
            'dariFilter' => $dariFilter,
            'sampaiFilter' => $sampaiFilter,
            'jenisAuditFilter' => $jenisAuditFilter,
            'satkerOptions' => $satkerOptions,
            'totalCount' => $filtered->count(),
            'totalNilai' => $totalNilai,
            'tabulasis' => $filtered->values(),
            'bidangDisplay' => $bidangDisplay,
            'auditiDisplay' => $auditiDisplay,
        ];
    }

    /**
     * Normalisasi string bidang ke 4 bidang standar (menggunakan nama asli sesuai PKA).
     */
    public function normalizeBidang(string $bidang): string
    {
        $b = strtoupper(trim($bidang));
        if (str_contains($b, 'OPERASIONAL') || str_contains($b, 'OPSNAL')) {
            return 'Operasional';
        }
        if (str_contains($b, 'SDM') || str_contains($b, 'SUMBER DAYA MANUSIA')) {
            return 'Sumber Daya Manusia';
        }
        if (str_contains($b, 'LOGISTIK') || str_contains($b, 'LOG')) {
            return 'Logistik';
        }
        if (str_contains($b, 'GARKEU') || str_contains($b, 'ANGGARAN') || str_contains($b, 'KEUANGAN')) {
            return 'Manajemen Anggaran dan Keuangan';
        }

        return trim($bidang);
    }
}
