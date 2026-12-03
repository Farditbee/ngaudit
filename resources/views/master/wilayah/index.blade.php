<x-admin-layout :breadcrumbs="['Data Master', 'Perangkat Daerah']">
    <div class="space-y-6" x-data="wilayahDataTable(@js($tableConfig))">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-semibold tracking-tight">Data Wilayah &amp; Perangkat Daerah</h1>
                <p class="text-sm text-neutral-500 dark:text-neutral-400">
                    Hierarki struktur perangkat daerah Kabupaten Lampung Tengah berdasarkan wilayah induk dan sub-wilayah.
                </p>
            </div>

            <button
                type="button"
                x-on:click="openCreateModal()"
                class="inline-flex h-9 items-center gap-2 rounded-md bg-neutral-900 px-4 text-sm font-medium text-white shadow-xs transition-colors hover:bg-neutral-800 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200"
            >
                <x-lucide-plus class="h-4 w-4" />
                <span>Tambah Wilayah / Perangkat Daerah</span>
            </button>
        </div>

        <div x-data="{ activeScope: 'dinas' }" class="rounded-xl border border-neutral-200 bg-white p-5 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-neutral-200 pb-4 dark:border-neutral-800">
                <div>
                    <h2 class="text-sm font-bold text-neutral-900 dark:text-neutral-100">Hierarki Wilayah dan Perangkat Daerah</h2>
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">Pilih lingkup untuk melihat struktur Dinas atau Kecamatan secara nested.</p>
                </div>
                <div class="rounded-md bg-sky-50 px-3 py-2 text-xs font-semibold text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                    {{ $jumlahUnit }} unit terdaftar
                </div>
            </div>

            <div class="mb-5 flex gap-2 border-b border-neutral-200 pb-3 dark:border-neutral-800">
                <button
                    type="button"
                    x-on:click="activeScope = 'dinas'"
                    class="rounded-md border px-4 py-2 text-xs font-semibold transition-colors"
                    x-bind:class="activeScope === 'dinas'
                        ? 'border-neutral-900 bg-neutral-900 text-white dark:border-white dark:bg-white dark:text-neutral-900'
                        : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-950 dark:text-neutral-400 dark:hover:bg-neutral-900'"
                >
                    DINAS / BADAN / OPD ({{ count($dinasPohon) }})
                </button>
                <button
                    type="button"
                    x-on:click="activeScope = 'kecamatan'"
                    class="rounded-md border px-4 py-2 text-xs font-semibold transition-colors"
                    x-bind:class="activeScope === 'kecamatan'
                        ? 'border-neutral-900 bg-neutral-900 text-white dark:border-white dark:bg-white dark:text-neutral-900'
                        : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 dark:border-neutral-800 dark:bg-neutral-950 dark:text-neutral-400 dark:hover:bg-neutral-900'"
                >
                    KECAMATAN ({{ count($kecamatanPohon) }})
                </button>
            </div>

            <div x-show="activeScope === 'dinas'" x-cloak class="overflow-x-auto">
                <div class="mb-3 text-xs font-semibold text-neutral-700 dark:text-neutral-300">Struktur Dinas / Badan / OPD</div>
                <ul class="min-w-[860px] space-y-2">
                    @forelse ($dinasPohon as $unit)
                        @include('master.wilayah._node', ['unit' => $unit])
                    @empty
                        <li class="rounded-lg border border-dashed border-neutral-300 p-8 text-center text-sm text-neutral-500 dark:border-neutral-700 dark:text-neutral-400">
                            Belum ada data Dinas / Badan / OPD.
                        </li>
                    @endforelse
                </ul>
            </div>

            <div x-show="activeScope === 'kecamatan'" x-cloak class="overflow-x-auto">
                <div class="mb-3 text-xs font-semibold text-neutral-700 dark:text-neutral-300">Struktur Kecamatan</div>
                <ul class="min-w-[860px] space-y-2">
                    @forelse ($kecamatanPohon as $unit)
                        @include('master.wilayah._node', ['unit' => $unit])
                    @empty
                        <li class="rounded-lg border border-dashed border-neutral-300 p-8 text-center text-sm text-neutral-500 dark:border-neutral-700 dark:text-neutral-400">
                            Belum ada data Kecamatan.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <x-master.wilayah-modals />
    </div>
</x-admin-layout>
