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
    </div>
</x-admin-layout>
