<x-admin-layout :breadcrumbs="['Profile']">
    <div class="space-y-6" x-data="userDataTable(@js($profileConfig))" x-init="openEditModal(@js($profileUser))">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Profile</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                Kelola informasi akun, peran, cakupan wilayah kerja, dan tanda tangan Anda.
            </p>
        </div>

        <x-master.user-modals :profile="true" />
    </div>
</x-admin-layout>
