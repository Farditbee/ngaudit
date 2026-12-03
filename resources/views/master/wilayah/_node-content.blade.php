<div class="flex min-w-0 flex-1 items-center gap-3">
    <span class="w-28 shrink-0 font-mono text-[11px] font-semibold text-neutral-500 dark:text-neutral-400">{{ $unit['code'] }}</span>
    <span class="min-w-0 flex-1 truncate text-sm font-semibold text-neutral-900 dark:text-neutral-100">{{ $unit['name'] }}</span>
    <div class="ml-auto flex shrink-0 items-center gap-2">
        <span class="rounded-full bg-sky-50 px-2 py-1 text-[10px] font-semibold uppercase text-sky-700 dark:bg-sky-950/50 dark:text-sky-300">{{ $unit['jenis_unit'] }}</span>
        <span class="text-[11px] text-neutral-500 dark:text-neutral-400">{{ $unit['level_label'] }}</span>
        @if ($unit['level'] !== 'root')
            <button
                type="button"
                x-on:click.stop="openEditModal(unit)"
                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300 dark:hover:bg-neutral-800"
                title="Edit Wilayah"
            >
                <x-lucide-pencil class="h-3.5 w-3.5" />
            </button>
            <button
                type="button"
                x-on:click.stop="confirmDelete(unit)"
                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-red-200 bg-white text-red-600 hover:bg-red-50 dark:border-red-900/50 dark:bg-neutral-900 dark:text-red-400 dark:hover:bg-red-950/40"
                title="Hapus Wilayah"
            >
                <x-lucide-trash-2 class="h-3.5 w-3.5" />
            </button>
        @endif
    </div>
</div>
