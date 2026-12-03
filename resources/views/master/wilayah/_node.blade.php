@php
    $children = $unit['children'] ?? [];
    $hasChildren = count($children) > 0;
    $actionUnit = $unit;
    unset($actionUnit['children']);
@endphp

<li x-data="{ unit: @js($actionUnit) }" class="rounded-lg border border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-950">
    @if ($hasChildren)
        <details class="group">
            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-lg px-3 py-2.5 transition-colors hover:bg-neutral-50 dark:hover:bg-neutral-900 [&::-webkit-details-marker]:hidden">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-neutral-100 text-base leading-none text-neutral-500 transition-transform group-open:rotate-90 dark:bg-neutral-800 dark:text-neutral-400">›</span>
                @include('master.wilayah._node-content', ['unit' => $unit])
            </summary>
            <ul class="ml-7 space-y-2 border-l border-neutral-200 pb-2 pl-3 dark:border-neutral-800">
                @foreach ($children as $child)
                    @include('master.wilayah._node', ['unit' => $child])
                @endforeach
            </ul>
        </details>
    @else
        <div class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-neutral-50 dark:hover:bg-neutral-900">
            <span class="h-6 w-6 shrink-0"></span>
            @include('master.wilayah._node-content', ['unit' => $unit])
        </div>
    @endif
</li>
