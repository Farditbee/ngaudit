<x-admin-layout :breadcrumbs="['Anev', $lingkup, 'Penyelesaian Tabulasi']">
    <x-slot:title>Penyelesaian Tabulasi — {{ $lingkup }}</x-slot:title>

    <div
        class="space-y-6"
        x-data="{
            activeTahap: {{ $activeTahap }},
            activeTabel: 'temuan',
            lingkup: @js($lingkup),
            tahap1: @js($tahap1),
            tahap2: @js($tahap2),
            selectedSatker: null,
            get currentData() {
                return this.activeTahap === 1 ? this.tahap1 : this.tahap2;
            },
            openSubUnitModal(satker) {
                this.selectedSatker = satker;
            },
            closeSubUnitModal() {
                this.selectedSatker = null;
            },
            buildTraceUrl(satker, status = null, subUnit = null, jenisTabulasi = null) {
                const params = new URLSearchParams();
                params.set('tahap', this.activeTahap);
                if (satker) params.set('satker', satker);
                if (status) params.set('status_tinjut', status);
                if (subUnit && subUnit !== 'Unit Induk') params.set('sub_unit', subUnit);
                if (jenisTabulasi) params.set('jenis_tabulasi', jenisTabulasi);

                const dari = @js($filters['dari'] ?? '');
                const sampai = @js($filters['sampai'] ?? '');
                const jenisAudit = @js($filters['jenis_audit'] ?? '');
                if (dari) params.set('dari', dari);
                if (sampai) params.set('sampai', sampai);
                if (jenisAudit && jenisAudit !== 'Semua') params.set('jenis_audit', jenisAudit);

                const base = '{{ url('/trace_anev_data_temuan_') }}' + this.lingkup.toLowerCase();
                return base + '?' + params.toString();
            },
            statusLabel(status) {
                return status === 'belum'
                    ? 'Belum'
                    : status === 'sudah'
                        ? 'Sudah'
                        : status.charAt(0).toUpperCase() + status.slice(1);
            },
            jenisTabulasiLabel(jenisTabulasi) {
                return jenisTabulasi.charAt(0).toUpperCase() + jenisTabulasi.slice(1);
            },
            cellNumber(row, key) {
                return this.activeTabel === 'nilai'
                    ? Number(row[key + '_nilai'] || 0)
                    : Number(row[key] || 0);
            },
            cellValue(row, key) {
                const value = this.cellNumber(row, key);

                return this.activeTabel === 'nilai'
                    ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)
                    : value;
            },
        }"
    >
        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <h3 class="border-b border-neutral-200 pb-3 text-sm font-semibold text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                Filter Data
            </h3>

            <form method="GET" action="{{ url()->current() }}" class="mt-4">
                <input type="hidden" name="tahap" :value="activeTahap" />

                <div class="flex flex-wrap items-end gap-4">
                    <div class="w-full sm:w-44">
                        <label for="filter_dari" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">Dari</label>
                        <input id="filter_dari" name="dari" type="date" value="{{ $filters['dari'] ?? '' }}" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200" />
                    </div>
                    <div class="w-full sm:w-44">
                        <label for="filter_sampai" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">Sampai</label>
                        <input id="filter_sampai" name="sampai" type="date" value="{{ $filters['sampai'] ?? '' }}" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200" />
                    </div>
                    <div class="w-full sm:w-56">
                        <label for="filter_jenis_audit" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">Audit</label>
                        <select id="filter_jenis_audit" name="jenis_audit" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                            <option value="">Semua</option>
                            <option value="Audit Kinerja" @selected(($filters['jenis_audit'] ?? '') === 'Audit Kinerja')>Audit Kinerja</option>
                            <option value="Audit PNBP" @selected(($filters['jenis_audit'] ?? '') === 'Audit PNBP')>Audit PNBP</option>
                            <option value="Audit Tujuan Tertentu" @selected(($filters['jenis_audit'] ?? '') === 'Audit Tujuan Tertentu')>Audit Tujuan Tertentu</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-700">Filter</button>
                        @if (! empty($filters['dari']) || ! empty($filters['sampai']) || ! empty($filters['jenis_audit']))
                            <a href="{{ url()->current() }}" class="inline-flex items-center rounded-lg bg-neutral-100 px-4 py-2 text-xs font-semibold text-neutral-700 hover:bg-neutral-200 dark:bg-neutral-800 dark:text-neutral-300">Reset</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <div class="flex items-center gap-2 border-b border-neutral-200 pb-4 dark:border-neutral-800">
                @foreach ([1 => 'PENYELESAIAN TAHAP 1', 2 => 'PENYELESAIAN TAHAP 2'] as $tahap => $label)
                    <a href="{{ request()->fullUrlWithQuery(['tahap' => $tahap]) }}" class="rounded-md px-4 py-2 text-xs uppercase tracking-wider transition-all {{ $activeTahap === $tahap ? 'border border-neutral-300 bg-white font-bold text-neutral-800 shadow-2xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100' : 'font-semibold text-neutral-500 hover:text-neutral-800 dark:text-neutral-400' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="my-6 space-y-1 text-center">
                <h1 class="text-xs font-bold uppercase tracking-wider text-neutral-800 underline decoration-1 underline-offset-4 dark:text-neutral-100">REKAPITULASI PENYELESAIAN TABULASI</h1>
                <div class="text-xs font-bold uppercase tracking-wider text-neutral-700 underline decoration-1 underline-offset-4 dark:text-neutral-300" x-text="currentData.tahap_roman"></div>
                <div class="text-xs font-semibold text-neutral-600 underline decoration-1 underline-offset-4 dark:text-neutral-400" x-text="currentData.date_range"></div>
            </div>

            <div class="mb-4 flex items-center gap-2 border-b border-neutral-200 dark:border-neutral-800">
                <button
                    type="button"
                    class="rounded-md px-4 py-2 text-xs font-semibold uppercase tracking-wider transition-all"
                    :class="activeTabel === 'temuan' ? 'border border-neutral-300 bg-white font-bold text-neutral-800 shadow-2xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100' : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                    x-on:click="activeTabel = 'temuan'"
                >
                    Tabel Temuan
                </button>
                <button
                    type="button"
                    class="rounded-md px-4 py-2 text-xs font-semibold uppercase tracking-wider transition-all"
                    :class="activeTabel === 'nilai' ? 'border border-neutral-300 bg-white font-bold text-neutral-800 shadow-2xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100' : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                    x-on:click="activeTabel = 'nilai'"
                >
                    Tabel Nilai Temuan
                </button>
            </div>

            <h3 class="mb-3 text-xs font-bold text-neutral-800 dark:text-neutral-200" x-text="(activeTabel === 'nilai' ? 'Rekap Nilai Temuan Per ' : 'Rekap Status Per ') + '{{ $lingkup }} - Tahap ' + activeTahap"></h3>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-sky-300 text-xs dark:border-neutral-700">
                    <thead>
                        <tr class="bg-neutral-50/80 text-center font-bold tracking-wider text-neutral-600 dark:bg-neutral-900/60 dark:text-neutral-300">
                            <th rowspan="2" class="border border-sky-300 px-4 py-3 align-middle dark:border-neutral-700">{{ strtoupper($lingkup) }}</th>
                            <th colspan="2" class="border border-sky-300 px-4 py-2 dark:border-neutral-700">TINDAK LANJUT</th>
                            <th colspan="2" class="border border-sky-300 px-4 py-2 dark:border-neutral-700">STATUS UJI NILAI</th>
                            <th colspan="3" class="border border-sky-300 px-4 py-2 dark:border-neutral-700">JENIS TABULASI</th>
                            <th rowspan="2" class="border border-sky-300 px-4 py-3 align-middle dark:border-neutral-700">TOTAL TABULASI</th>
                        </tr>
                        <tr class="bg-neutral-50/80 text-center font-bold tracking-wider text-neutral-600 dark:bg-neutral-900/60 dark:text-neutral-300">
                            <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">BELUM</th>
                            <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">SUDAH</th>
                            <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">KOREKSI</th>
                            <th class="border border-sky-300 px-4 py-2 text-emerald-600 dark:border-neutral-700 dark:text-emerald-400">SELESAI</th>
                            <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">TEMUAN</th>
                            <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">KONSULTASI</th>
                            <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">POSITIF</th>
                        </tr>
                    </thead>
                    <tbody class="text-neutral-800 dark:text-neutral-200">
                        <template x-for="row in currentData.rows" :key="row.satker">
                            <tr class="hover:bg-neutral-50/50 dark:hover:bg-neutral-900/40">
                                <td class="border border-sky-300 px-4 py-3 dark:border-neutral-700">
                                    <button
                                        type="button"
                                        class="group flex w-full cursor-pointer items-center justify-between text-left font-semibold uppercase text-sky-700 transition-colors hover:text-sky-900 hover:underline dark:text-sky-400 dark:hover:text-sky-200"
                                        x-on:click="openSubUnitModal(row)"
                                        :title="'Klik untuk melihat rincian sub unit ' + row.satker"
                                    >
                                        <span x-text="row.satker"></span>
                                        <svg class="ml-1 h-3.5 w-3.5 shrink-0 text-sky-600 opacity-0 transition-opacity group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </button>
                                </td>
                                <template x-for="status in ['belum', 'sudah', 'koreksi', 'selesai']" :key="status">
                                    <td class="border border-sky-300 px-4 py-3 text-center font-medium dark:border-neutral-700">
                                        <template x-if="Number(row[status] || 0) > 0">
                                            <a :href="buildTraceUrl(row.satker, statusLabel(status))" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-600 hover:text-blue-800 hover:underline dark:text-blue-400" x-text="cellValue(row, status)"></a>
                                        </template>
                                        <template x-if="Number(row[status] || 0) <= 0"><span class="text-neutral-400" x-text="cellValue(row, status)"></span></template>
                                    </td>
                                </template>
                                <template x-for="jenisTabulasi in ['temuan', 'konsultasi', 'positif']" :key="'jenis-' + jenisTabulasi">
                                    <td class="border border-sky-300 px-4 py-3 text-center font-medium dark:border-neutral-700">
                                        <template x-if="Number(row[jenisTabulasi] || 0) > 0">
                                            <a :href="buildTraceUrl(row.satker, null, null, jenisTabulasiLabel(jenisTabulasi))" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-600 hover:text-blue-800 hover:underline dark:text-blue-400" x-text="cellValue(row, jenisTabulasi)"></a>
                                        </template>
                                        <template x-if="Number(row[jenisTabulasi] || 0) <= 0"><span class="text-neutral-400" x-text="cellValue(row, jenisTabulasi)"></span></template>
                                    </td>
                                </template>
                                <td class="border border-sky-300 px-4 py-3 text-center font-bold dark:border-neutral-700">
                                    <template x-if="Number(row.total || 0) > 0">
                                        <a :href="buildTraceUrl(row.satker)" target="_blank" rel="noopener noreferrer" class="font-bold text-neutral-900 hover:text-blue-600 hover:underline dark:text-neutral-100" x-text="cellValue(row, 'total')"></a>
                                    </template>
                                    <template x-if="Number(row.total || 0) <= 0"><span class="text-neutral-400" x-text="cellValue(row, 'total')"></span></template>
                                </td>
                            </tr>
                        </template>
                        <tr class="bg-[#fef3c7] font-bold text-neutral-900 dark:bg-amber-950/40 dark:text-amber-100">
                            <td class="border border-sky-300 px-4 py-3 uppercase dark:border-neutral-700">TOTAL</td>
                            <template x-for="status in ['belum', 'sudah', 'koreksi', 'selesai']" :key="'total-' + status">
                                <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="cellValue(currentData.total, status)"></td>
                            </template>
                            <template x-for="jenisTabulasi in ['temuan', 'konsultasi', 'positif']" :key="'total-jenis-' + jenisTabulasi">
                                <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="cellValue(currentData.total, jenisTabulasi)"></td>
                            </template>
                            <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="cellValue(currentData.total, 'total')"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="selectedSatker !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" x-on:click.self="closeSubUnitModal()">
            <div class="max-h-[85vh] w-full max-w-5xl overflow-auto rounded-xl bg-white p-6 shadow-xl dark:bg-neutral-950">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-900 dark:text-neutral-100" x-text="selectedSatker ? selectedSatker.satker : ''"></h3>
                        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400" x-text="'Rincian Sub Unit - Tahap ' + activeTahap + ' (' + currentData.date_range + ')' "></p>
                    </div>
                    <button type="button" class="text-xl text-neutral-500 hover:text-neutral-800 dark:hover:text-neutral-200" x-on:click="closeSubUnitModal()">&times;</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse border border-sky-300 text-xs dark:border-neutral-700">
                        <thead>
                            <tr class="bg-neutral-50/80 text-center font-bold tracking-wider text-neutral-600 dark:bg-neutral-900/60 dark:text-neutral-300">
                                <th rowspan="2" class="border border-sky-300 px-3 py-3 align-middle dark:border-neutral-700">NO</th>
                                <th rowspan="2" class="border border-sky-300 px-4 py-3 text-left align-middle dark:border-neutral-700">SUB UNIT</th>
                                <th colspan="2" class="border border-sky-300 px-4 py-2 dark:border-neutral-700">TINDAK LANJUT</th>
                                <th colspan="2" class="border border-sky-300 px-4 py-2 dark:border-neutral-700">STATUS UJI NILAI</th>
                                <th colspan="3" class="border border-sky-300 px-4 py-2 dark:border-neutral-700">JENIS TABULASI</th>
                                <th rowspan="2" class="border border-sky-300 px-4 py-3 align-middle dark:border-neutral-700">TOTAL TABULASI</th>
                            </tr>
                            <tr class="bg-neutral-50/80 text-center font-bold tracking-wider text-neutral-600 dark:bg-neutral-900/60 dark:text-neutral-300">
                                <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">BELUM</th>
                                <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">SUDAH</th>
                                <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">KOREKSI</th>
                                <th class="border border-sky-300 px-4 py-2 text-emerald-600 dark:border-neutral-700 dark:text-emerald-400">SELESAI</th>
                                <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">TEMUAN</th>
                                <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">KONSULTASI</th>
                                <th class="border border-sky-300 px-4 py-2 dark:border-neutral-700">POSITIF</th>
                            </tr>
                        </thead>
                        <tbody class="text-neutral-800 dark:text-neutral-200">
                            <template x-for="subUnit in (selectedSatker?.sub_units || [])" :key="subUnit.nama_sub">
                                <tr class="hover:bg-neutral-50/50 dark:hover:bg-neutral-900/40">
                                    <td class="border border-sky-300 px-3 py-3 text-center dark:border-neutral-700" x-text="subUnit.no"></td>
                                    <td class="border border-sky-300 px-4 py-3 font-semibold uppercase dark:border-neutral-700" x-text="subUnit.nama_sub"></td>
                                    <template x-for="status in ['belum', 'sudah', 'koreksi', 'selesai']" :key="'sub-' + status">
                                        <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700">
                                            <template x-if="Number(subUnit[status] || 0) > 0">
                                                <a :href="buildTraceUrl(selectedSatker.satker, statusLabel(status), subUnit.nama_sub)" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-600 hover:underline dark:text-blue-400" x-text="cellValue(subUnit, status)"></a>
                                            </template>
                                            <template x-if="Number(subUnit[status] || 0) <= 0"><span class="text-neutral-400" x-text="cellValue(subUnit, status)"></span></template>
                                        </td>
                                    </template>
                                    <template x-for="jenisTabulasi in ['temuan', 'konsultasi', 'positif']" :key="'sub-jenis-' + jenisTabulasi">
                                        <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700">
                                            <template x-if="Number(subUnit[jenisTabulasi] || 0) > 0">
                                                <a :href="buildTraceUrl(selectedSatker.satker, null, subUnit.nama_sub, jenisTabulasiLabel(jenisTabulasi))" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-600 hover:underline dark:text-blue-400" x-text="cellValue(subUnit, jenisTabulasi)"></a>
                                            </template>
                                            <template x-if="Number(subUnit[jenisTabulasi] || 0) <= 0"><span class="text-neutral-400" x-text="cellValue(subUnit, jenisTabulasi)"></span></template>
                                        </td>
                                    </template>
                                    <td class="border border-sky-300 px-4 py-3 text-center font-bold dark:border-neutral-700">
                                        <template x-if="Number(subUnit.total || 0) > 0">
                                            <a :href="buildTraceUrl(selectedSatker.satker, null, subUnit.nama_sub)" target="_blank" rel="noopener noreferrer" class="font-bold text-neutral-900 hover:text-blue-600 hover:underline dark:text-neutral-100" x-text="cellValue(subUnit, 'total')"></a>
                                        </template>
                                        <template x-if="Number(subUnit.total || 0) <= 0"><span class="text-neutral-400" x-text="cellValue(subUnit, 'total')"></span></template>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="!selectedSatker || !selectedSatker.sub_units || selectedSatker.sub_units.length === 0">
                                <tr>
                                    <td colspan="10" class="border border-sky-300 px-4 py-6 text-center italic text-neutral-500 dark:border-neutral-700">Tidak ada sub unit.</td>
                                </tr>
                            </template>
                            <tr class="bg-[#fef3c7] font-bold text-neutral-900 dark:bg-amber-950/40 dark:text-amber-100">
                                <td colspan="2" class="border border-sky-300 px-4 py-3 text-center uppercase dark:border-neutral-700">TOTAL</td>
                                <template x-for="status in ['belum', 'sudah', 'koreksi', 'selesai']" :key="'sub-total-' + status">
                                    <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="selectedSatker ? cellValue(selectedSatker, status) : 0"></td>
                                </template>
                                <template x-for="jenisTabulasi in ['temuan', 'konsultasi', 'positif']" :key="'sub-total-jenis-' + jenisTabulasi">
                                    <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="selectedSatker ? cellValue(selectedSatker, jenisTabulasi) : 0"></td>
                                </template>
                                <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="selectedSatker ? cellValue(selectedSatker, 'total') : 0"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
