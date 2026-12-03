<x-admin-layout :breadcrumbs="['Anev', $lingkup, 'Trace Temuan']">
    <x-slot:title>Trace Data Anev — {{ $lingkup }}</x-slot:title>

    @php
        $serializedRows = $tabulasis->map(function ($t, $idx) {
            $sprinSatker = $t->kka?->pka?->sprin?->strukturPerangkatDaerah?->nama_unit;
            $kkaParent = $t->kka?->auditeePerangkatDaerah?->parent?->nama_unit;
            $kkaSatker = $t->kka?->auditeePerangkatDaerah?->nama_unit;
            $satkerName = ! empty($sprinSatker) ? trim($sprinSatker) : (! empty($kkaParent) ? trim($kkaParent) : trim((string) $kkaSatker));

            $subName = 'Unit Induk';
            if (! empty($kkaSatker) && ((int) ($t->kka?->auditeePerangkatDaerah?->level ?? 1)) > 1) {
                $subName = trim($kkaSatker);
            }

            $auditorName = $t->auditor?->name ?: ($t->kka?->dibuatOleh?->name ?: 'Auditor Inspektorat');
            $tglAudit = $t->kka?->tanggal_kka ? $t->kka->tanggal_kka->format('Y-m-d') : ($t->kka?->tanggal_dibuat ? $t->kka->tanggal_dibuat->format('Y-m-d') : '-');

            $statusTinjut = $t->status_tinjut ?: 'Belum Ditinjut';
            $hasTinjut = ! empty($t->tindak_lanjut) && trim(strip_tags((string) $t->tindak_lanjut)) !== '';
            $isSudah = in_array($statusTinjut, ['Sudah Ditinjut', 'Dalam Proses', 'Koreksi', 'Belum Sesuai', 'Selesai'], true) || $hasTinjut;

            $statusBadge = 'Belum Ditinjut';
            $statusClass = 'bg-red-500';
            if ($isSudah) {
                if ($statusTinjut === 'Selesai') {
                    $statusBadge = 'Selesai';
                    $statusClass = 'bg-emerald-600';
                } else {
                    $statusBadge = 'Koreksi';
                    $statusClass = 'bg-amber-500';
                }
            }

            // Normalisasi bidang ke nama asli sesuai PKA
            $rawBidang = trim((string) ($t->bidang ?: ($t->kka?->pka?->bidang ?: 'Operasional')));
            $bU = strtoupper($rawBidang);
            $normBidang = 'Operasional';
            if (str_contains($bU, 'OPERASIONAL') || str_contains($bU, 'OPSNAL')) {
                $normBidang = 'Operasional';
            } elseif (str_contains($bU, 'SUMBER DAYA MANUSIA') || str_contains($bU, 'SDM')) {
                $normBidang = 'Sumber Daya Manusia';
            } elseif (str_contains($bU, 'LOGISTIK') || str_contains($bU, 'LOG')) {
                $normBidang = 'Logistik';
            } elseif (str_contains($bU, 'ANGGARAN') || str_contains($bU, 'KEUANGAN') || str_contains($bU, 'GARKEU')) {
                $normBidang = 'Manajemen Anggaran dan Keuangan';
            }

            $bidangBadgeClass = match ($normBidang) {
                'Operasional' => 'bg-sky-100 text-sky-800 border border-sky-300 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800',
                'Sumber Daya Manusia' => 'bg-emerald-100 text-emerald-800 border border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800',
                'Logistik' => 'bg-amber-100 text-amber-800 border border-amber-300 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
                'Manajemen Anggaran dan Keuangan' => 'bg-purple-100 text-purple-800 border border-purple-300 dark:bg-purple-950/60 dark:text-purple-300 dark:border-purple-800',
                default => 'bg-neutral-100 text-neutral-800 border border-neutral-300 dark:bg-neutral-800 dark:text-neutral-300',
            };

            return [
                'id' => $t->id,
                'no' => $idx + 1,
                'nomor_temuan' => $t->nomor,
                'status_tinjut' => $statusTinjut,
                'status_badge' => $statusBadge,
                'status_class' => $statusClass,
                'bidang' => $normBidang,
                'bidang_raw' => $rawBidang,
                'bidang_badge_class' => $bidangBadgeClass,
                'satker' => $satkerName,
                'sub_unit' => $subName,
                'auditor_name' => $auditorName,
                'tgl_audit' => $tglAudit,
                'nomor_kka' => $t->kka?->nomor_kka ?: '-',
                'kode_temuan' => $t->kodeTemuan ? "({$t->kodeTemuan->kode}) {$t->kodeTemuan->deskripsi}" : null,
                'sub_kode_temuan' => $t->subKodeTemuan ? "({$t->subKodeTemuan->kode}) {$t->subKodeTemuan->deskripsi}" : null,
                'uraian_temuan' => $t->uraian_temuan ?: '-',
                'uraian_kriteria' => $t->uraian_kriteria ?: ($t->kriteria?->deskripsi ?: '-'),
                'nilai_temuan' => $t->nilai_temuan,
                'nilai_formatted' => $t->nilai_temuan ? ('Rp ' . number_format((float) $t->nilai_temuan, 0, ',', '.')) : '-',
                'uraian_sebab' => $t->uraian_sebab ?: '-',
                'uraian_akibat' => $t->uraian_akibat ?: '-',
                'uraian_rekomendasi' => $t->uraian_rekomendasi ?: '-',
                'tindak_lanjut' => $t->tindak_lanjut ?: '<p class="italic text-neutral-400">Belum ada tindak lanjut</p>',
                'kesimpulan_tinjut' => $t->kesimpulan_tinjut ?: '-',
                'alasan_tinjut' => $t->alasan_tinjut ?: '-',
                'has_lampiran' => ! empty($t->lampiran_tinjut_path) || ($t->lampirans && $t->lampirans->isNotEmpty()),
                'lampiran_url' => ! empty($t->lampiran_tinjut_path) ? asset('storage/' . $t->lampiran_tinjut_path) : null,
                'lampiran_name' => $t->lampiran_tinjut_name ?: 'Dokumen Lampiran.pdf',
            ];
        });
    @endphp

    <div
        class="space-y-6"
        x-data="{
            allRows: @js($serializedRows),
            search: '',
            selectedLampiran: null,
            get filteredTotalNilai() {
                const total = this.filteredRows.reduce((acc, r) => acc + (parseFloat(r.nilai_temuan) || 0), 0);
                return 'IDR ' + new Intl.NumberFormat('id-ID').format(total);
            },
            get filteredRows() {
                const q = this.search.toLowerCase().trim();
                if (!q) return this.allRows;
                return this.allRows.filter(r => (
                    r.satker.toLowerCase().includes(q) ||
                    r.sub_unit.toLowerCase().includes(q) ||
                    r.auditor_name.toLowerCase().includes(q) ||
                    r.nomor_kka.toLowerCase().includes(q) ||
                    (r.uraian_temuan && r.uraian_temuan.toLowerCase().includes(q)) ||
                    (r.kode_temuan && r.kode_temuan.toLowerCase().includes(q))
                ));
            }
        }"
    >
        {{-- Card Header: Sesuai Screenshot 2 --}}
        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-neutral-200 pb-4 dark:border-neutral-800">
                <div class="flex items-center gap-3">
                    <h1 class="text-base font-bold text-neutral-900 dark:text-neutral-100">
                        Trace Data Anev
                    </h1>
                </div>

                <div class="text-xs text-neutral-500 dark:text-neutral-400">
                    Lingkup: <span class="font-bold text-neutral-800 dark:text-neutral-200">{{ $lingkup }}</span>
                </div>
            </div>

            {{-- Title & Stats Summary (Sesuai Screenshot 2) --}}
            <div class="mt-5 text-center space-y-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-800 dark:text-neutral-200">
                    TRACE TEMUAN AUDIT (JML: <span x-text="filteredRows.length"></span>)
                </h2>

                <p class="text-xs font-medium text-neutral-600 dark:text-neutral-400">
                    Total - <span class="font-bold text-neutral-900 dark:text-white" x-text="filteredRows.length"></span> temuan
                    <span class="mx-1 text-neutral-300 dark:text-neutral-700">|</span>
                    Total - nilai temuan: <span class="font-bold text-neutral-900 dark:text-white" x-text="filteredTotalNilai">IDR {{ number_format($totalNilai, 0, ',', '.') }}</span>
                </p>

                {{-- Badges Row --}}
                <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                        Periode {{ $dateRange }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                        TAHAP: {{ $tahap }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                        SATKER: {{ $satkerFilter ?: 'Semua' }}
                    </span>
                    @if ($subUnitFilter)
                        <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                            SUB: {{ $subUnitFilter }}
                        </span>
                    @endif
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                        BIDANG: {{ $bidangFilter ?: 'Semua' }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                        Jenis Tabulasi: temuan
                    </span>
                    @if ($statusFilter)
                        <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                            STATUS: {{ $statusFilter }}
                        </span>
                    @endif
                    @if ($kodeTemuanDisplay)
                        <span class="inline-flex items-center rounded-full bg-blue-600 px-3 py-1 text-[11px] font-semibold text-white shadow-2xs">
                            KODE TEMUAN: {{ $kodeTemuanDisplay }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Search Toolbar --}}
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-4 dark:border-neutral-800">
                <div class="w-full sm:w-80">
                    <div class="relative">
                        <x-lucide-search class="absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-neutral-400" />
                        <input
                            type="text"
                            x-model="search"
                            placeholder="Cari satker, auditor, nomor kka, temuan..."
                            class="h-9 w-full rounded-lg border border-neutral-300 bg-white pl-9 pr-3 text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-blue-500 focus:outline-hidden focus:ring-2 focus:ring-blue-200 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100 dark:focus:ring-blue-900"
                        />
                    </div>
                </div>
            </div>
        </div>

        {{-- Tombol Cetak di Antara Card --}}
        <div class="flex items-center justify-end">
            <a
                href="{{ route('anev.trace.print', array_merge(['lingkup' => strtolower($lingkup)], request()->query())) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-blue-700 focus:outline-hidden focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition dark:bg-blue-600 dark:hover:bg-blue-500"
            >
                <x-lucide-printer class="h-4 w-4" />
                <span>Cetak</span>
            </a>
        </div>

        {{-- Table Grid Penuh Sesuai Screenshot 2 & Format Tindak Lanjut Tabulasi --}}
        <div class="rounded-xl border border-neutral-200 bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <div class="overflow-x-auto rounded border border-neutral-200 dark:border-neutral-800">
                <table class="min-w-[1500px] w-full table-fixed border-collapse text-left text-[11px]">
                    <thead>
                        <tr class="border-b border-neutral-200 bg-neutral-50/80 text-[10px] font-bold uppercase tracking-wider text-neutral-600 dark:border-neutral-800 dark:bg-neutral-900/60 dark:text-neutral-400">
                            <th class="w-12 border-r border-neutral-200 px-2 py-3 text-center dark:border-neutral-800">NO</th>
                            <th class="w-24 border-r border-neutral-200 px-2 py-3 text-center dark:border-neutral-800">STATUS</th>
                            <th class="w-48 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">OLEH</th>
                            <th class="w-80 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">TEMUAN</th>
                            <th class="w-48 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">KRITERIA</th>
                            <th class="w-28 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">NILAI</th>
                            <th class="w-44 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">SEBAB</th>
                            <th class="w-44 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">AKIBAT</th>
                            <th class="w-48 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">REKOMENDASI</th>
                            <th class="w-48 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">TINDAK LANJUT</th>
                            <th class="w-32 border-r border-neutral-200 px-3 py-3 dark:border-neutral-800">KESIMPULAN</th>
                            <th class="w-32 px-3 py-3">ALASAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        <template x-if="filteredRows.length === 0">
                            <tr>
                                <td colspan="12" class="px-4 py-12 text-center text-xs text-neutral-500 dark:text-neutral-400">
                                    Tidak ada data temuan audit yang sesuai dengan filter.
                                </td>
                            </tr>
                        </template>

                        <template x-for="(row, idx) in filteredRows" :key="row.id">
                            <tr class="align-top transition-colors hover:bg-neutral-50/60 dark:hover:bg-neutral-900/40">
                                {{-- 1. NO --}}
                                <td class="border-r border-neutral-200 px-2 py-3 text-center font-medium text-neutral-800 dark:border-neutral-800 dark:text-neutral-200" x-text="idx + 1"></td>

                                {{-- 2. STATUS --}}
                                <td class="border-r border-neutral-200 px-2 py-3 text-center dark:border-neutral-800">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <span
                                            class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-bold leading-tight text-white shadow-2xs"
                                            :class="row.status_class"
                                            x-text="row.status_badge"
                                        ></span>

                                        <template x-if="row.has_lampiran">
                                            <a
                                                :href="row.lampiran_url || '#'"
                                                target="_blank"
                                                class="inline-flex items-center gap-1 rounded bg-sky-500 px-2 py-0.5 text-[9px] font-semibold text-white hover:bg-sky-600 transition-colors"
                                            >
                                                <x-lucide-paperclip class="h-2.5 w-2.5" />
                                                <span>Lampiran</span>
                                            </a>
                                        </template>
                                    </div>
                                </td>

                                {{-- 3. OLEH (Auditor, Asal Satker/Kecamatan/Dinas, Tanggal Audit, KKA) --}}
                                <td class="border-r border-neutral-200 px-3 py-3 text-xs leading-snug dark:border-neutral-800">
                                    <div class="space-y-1">
                                        <div class="font-bold text-neutral-900 dark:text-neutral-100" x-text="row.auditor_name"></div>
                                        <div class="font-semibold text-blue-700 dark:text-blue-400">
                                            ( <span x-text="row.satker"></span> )
                                        </div>
                                        <template x-if="row.sub_unit && row.sub_unit !== 'Unit Induk'">
                                            <div class="text-[10px] text-neutral-500 dark:text-neutral-400 italic" x-text="row.sub_unit"></div>
                                        </template>
                                        <div class="text-[10px] text-neutral-500 dark:text-neutral-400 pt-0.5">
                                            Tgl Audit: <span class="font-medium text-neutral-700 dark:text-neutral-300" x-text="row.tgl_audit"></span>
                                        </div>
                                        <div class="text-[10px] text-neutral-500 dark:text-neutral-400">
                                            KKA: <span class="font-medium text-emerald-600 dark:text-emerald-400" x-text="row.nomor_kka"></span>
                                        </div>
                                    </div>
                                </td>

                                {{-- 4. TEMUAN (Badge Satker & Bidang, Kode Temuan, Sub Kode, Uraian Temuan) --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                                    <div class="space-y-1.5">
                                        {{-- Orange Satker Badge + Small Bidang Badge --}}
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="inline-flex items-center rounded bg-amber-500 px-2 py-0.5 text-[10px] font-bold uppercase text-white shadow-2xs" x-text="row.sub_unit !== 'Unit Induk' ? row.sub_unit : row.satker"></span>
                                            <span
                                                class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-bold shadow-2xs"
                                                :class="row.bidang_badge_class"
                                                x-text="row.bidang"
                                            ></span>
                                        </div>

                                        {{-- Kode & Sub Kode Temuan --}}
                                        <template x-if="row.kode_temuan">
                                            <div class="font-semibold text-neutral-900 dark:text-neutral-100 text-[11px]" x-text="row.kode_temuan"></div>
                                        </template>
                                        <template x-if="row.sub_kode_temuan">
                                            <div class="text-[10px] text-neutral-600 dark:text-neutral-400" x-text="row.sub_kode_temuan"></div>
                                        </template>

                                        {{-- Uraian Temuan Body --}}
                                        <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300 pt-1" x-html="row.uraian_temuan"></div>
                                    </div>
                                </td>

                                {{-- 5. KRITERIA --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                                    <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300" x-html="row.uraian_kriteria"></div>
                                </td>

                                {{-- 6. NILAI --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 font-semibold text-neutral-900 dark:border-neutral-800 dark:text-neutral-100" x-text="row.nilai_formatted"></td>

                                {{-- 7. SEBAB --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                                    <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300" x-html="row.uraian_sebab"></div>
                                </td>

                                {{-- 8. AKIBAT --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                                    <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300" x-html="row.uraian_akibat"></div>
                                </td>

                                {{-- 9. REKOMENDASI --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                                    <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300" x-html="row.uraian_rekomendasi"></div>
                                </td>

                                {{-- 10. TINDAK LANJUT --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                                    <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300" x-html="row.tindak_lanjut"></div>
                                </td>

                                {{-- 11. KESIMPULAN --}}
                                <td class="whitespace-normal break-words border-r border-neutral-200 px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                                    <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300" x-html="row.kesimpulan_tinjut"></div>
                                </td>

                                {{-- 12. ALASAN --}}
                                <td class="whitespace-normal break-words px-3 py-3 text-xs leading-relaxed text-neutral-800 dark:text-neutral-200">
                                    <div class="prose prose-xs max-w-none text-[11px] leading-relaxed text-neutral-700 dark:text-neutral-300" x-html="row.alasan_tinjut"></div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
