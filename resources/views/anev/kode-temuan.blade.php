<x-admin-layout :breadcrumbs="['Anev', $lingkup, 'Anev Per Kode Temuan']">
    <x-slot:title>Anev Per Kode Temuan — {{ $lingkup }}</x-slot:title>

    <div class="space-y-6" x-data="anevKodeTemuanDataTable(@js($tableConfig))">
        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
                <h2 class="text-xs font-semibold text-neutral-800 dark:text-neutral-200">Filter Data</h2>

                <form method="GET" action="{{ url()->current() }}" class="mt-3">
                    <input type="hidden" name="tahap" value="{{ $activeTahap }}" />

                    <div class="flex flex-wrap items-end gap-4">
                        <div class="w-full sm:w-44">
                            <label for="filter_dari" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">
                                Dari
                            </label>
                            <input
                                type="date"
                                id="filter_dari"
                                name="dari"
                                value="{{ $filters['dari'] ?? '' }}"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs text-neutral-800 focus:border-sky-500 focus:outline-hidden focus:ring-2 focus:ring-sky-200 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:focus:ring-sky-800"
                            />
                        </div>

                        <div class="w-full sm:w-44">
                            <label for="filter_sampai" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">
                                Sampai
                            </label>
                            <input
                                type="date"
                                id="filter_sampai"
                                name="sampai"
                                value="{{ $filters['sampai'] ?? '' }}"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs text-neutral-800 focus:border-sky-500 focus:outline-hidden focus:ring-2 focus:ring-sky-200 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:focus:ring-sky-800"
                            />
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-sky-700 focus:outline-hidden focus:ring-2 focus:ring-sky-500"
                            >
                                Filter
                            </button>

                            @if (! empty($filters['dari']) || ! empty($filters['sampai']))
                                <a
                                    href="{{ url()->current() }}"
                                    class="inline-flex items-center justify-center rounded-lg bg-neutral-100 px-4 py-2 text-xs font-semibold text-neutral-700 transition-colors hover:bg-neutral-200 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700"
                                >
                                    Reset
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <div class="flex items-center gap-2 border-b border-neutral-200 pb-4 dark:border-neutral-800">
                @foreach ([1 => 'PER KODE TEMUAN TAHAP 1', 2 => 'PER KODE TEMUAN TAHAP 2'] as $tahap => $label)
                    @php
                        $tahapUrl = request()->fullUrlWithQuery(['tahap' => $tahap]);
                    @endphp
                    <a
                        href="{{ $tahapUrl }}"
                        class="rounded-md px-4 py-2 text-xs uppercase tracking-wider transition-all {{ $activeTahap === $tahap ? 'border border-neutral-300 bg-white font-bold text-neutral-800 shadow-2xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100' : 'font-semibold text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="my-6 space-y-1 text-center">
                <h1 class="text-xs font-bold uppercase tracking-wider text-neutral-800 underline decoration-1 underline-offset-4 dark:text-neutral-100">
                    REKAPITULASI JUMLAH TEMUAN
                </h1>
                <p class="text-xs font-semibold text-neutral-600 underline decoration-1 underline-offset-4 dark:text-neutral-400">
                    TAHAP {{ $activeTahap }}
                </p>
            </div>

            <div x-data="{ activeView: 'table', chartData: @js($chartData), get maxCount() { return Math.max(1, ...this.chartData.map(item => item.jumlah)); } }">
                <div class="mb-4 flex items-center gap-2 border-b border-neutral-200 dark:border-neutral-800">
                    <button
                        type="button"
                        class="rounded-md px-4 py-2 text-xs font-semibold uppercase tracking-wider transition-all"
                        :class="activeView === 'table' ? 'border border-neutral-300 bg-white font-bold text-neutral-800 shadow-2xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100' : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        x-on:click="activeView = 'table'"
                    >
                        Data Table
                    </button>
                    <button
                        type="button"
                        class="rounded-md px-4 py-2 text-xs font-semibold uppercase tracking-wider transition-all"
                        :class="activeView === 'chart' ? 'border border-neutral-300 bg-white font-bold text-neutral-800 shadow-2xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100' : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        x-on:click="activeView = 'chart'"
                    >
                        Grafik
                    </button>
                </div>

                <div x-show="activeView === 'table'">
                    <x-data-table
                        :fixed="true"
                        searchPlaceholder="Cari kode atau deskripsi temuan..."
                        emptyMessage="Belum ada kode temuan yang tersedia."
                    >
                        <template x-for="(row, rIndex) in rows" :key="row.id">
                            <tr
                                class="border-b border-neutral-200 transition-colors hover:bg-neutral-100/60 last:border-b-0 dark:border-neutral-800 dark:hover:bg-neutral-800/40"
                                :class="rIndex % 2 === 0 ? 'bg-neutral-50/50 dark:bg-neutral-900/20' : 'bg-white dark:bg-neutral-950'"
                            >
                                <td class="whitespace-nowrap border-r border-neutral-200 px-4 py-3 text-center text-neutral-600 dark:border-neutral-800 dark:text-neutral-400" x-text="row.DT_RowIndex"></td>
                                <td class="whitespace-nowrap border-r border-neutral-200 px-4 py-3 text-center font-semibold text-neutral-900 dark:border-neutral-800 dark:text-neutral-100" x-text="row.kode"></td>
                                <td class="border-r border-neutral-200 px-4 py-3 text-neutral-800 dark:border-neutral-800 dark:text-neutral-200" x-text="row.nama"></td>
                                <td class="whitespace-nowrap px-4 py-3 text-center">
                                    <a
                                        :href="row.trace_url"
                                        class="inline-flex min-w-10 items-center justify-center rounded-full bg-blue-100 px-3 py-1 font-semibold text-blue-700 transition hover:bg-blue-200 hover:text-blue-900 dark:bg-blue-950/60 dark:text-blue-300 dark:hover:bg-blue-900/80"
                                        x-text="row.temuan_count"
                                    ></a>
                                </td>
                            </tr>
                        </template>
                    </x-data-table>
                </div>

                <div x-show="activeView === 'chart'" x-cloak>
                    <div class="rounded-xl border border-neutral-200 bg-neutral-50/50 p-6 dark:border-neutral-800 dark:bg-neutral-900/40">
                        <div class="mb-6 text-center">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-800 dark:text-neutral-200">GRAFIK JUMLAH TEMUAN PER KODE</h3>
                            <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">Kode temuan 01 sampai 10 — Tahap {{ $activeTahap }}</p>
                        </div>

                        <div class="flex h-80 items-end gap-2 overflow-x-auto border-b border-l border-neutral-300 px-4 pb-0 pt-6 dark:border-neutral-700">
                            <template x-for="item in chartData" :key="item.kode">
                                <div class="flex h-full min-w-12 flex-1 flex-col items-center justify-end gap-2">
                                    <span class="text-[11px] font-bold text-neutral-700 dark:text-neutral-300" x-text="item.jumlah"></span>
                                    <div
                                        class="w-full max-w-16 rounded-t-md bg-sky-500 transition-all duration-300 hover:bg-sky-600 dark:bg-sky-600 dark:hover:bg-sky-500"
                                        :style="`height: ${item.jumlah > 0 ? Math.max((item.jumlah / maxCount) * 100, 3) : 1}%`"
                                        :title="item.kode + ' - ' + item.nama + ': ' + item.jumlah + ' temuan'"
                                    ></div>
                                    <span class="text-xs font-bold text-neutral-700 dark:text-neutral-300" x-text="item.kode"></span>
                                </div>
                            </template>
                        </div>

                        <div class="mt-5 grid grid-cols-2 gap-2 text-xs sm:grid-cols-5 lg:grid-cols-10">
                            <template x-for="item in chartData" :key="'legend-' + item.kode">
                                <div class="rounded-md border border-neutral-200 bg-white p-2 text-center dark:border-neutral-800 dark:bg-neutral-950">
                                    <div class="font-bold text-neutral-800 dark:text-neutral-200" x-text="item.kode"></div>
                                    <div class="mt-1 text-neutral-500 dark:text-neutral-400" x-text="item.nama || 'Kode temuan'"></div>
                                    <div class="mt-1 font-bold text-sky-600 dark:text-sky-400" x-text="item.jumlah + ' temuan'"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
