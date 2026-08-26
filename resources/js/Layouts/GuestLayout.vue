<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center pt-6 sm:justify-center sm:pt-0 bg-gray-50 dark:bg-gray-900"
    >
        <div class="mb-6 flex flex-col items-center">
            <Link href="/">
                <ApplicationLogo class="h-20 w-20 fill-current text-gray-500 shadow-xl rounded-2xl transition-transform hover:scale-105" />
            </Link>
            <h2 class="mt-6 text-2xl font-bold text-gray-900 dark:text-white tracking-tight">
                Sistema<span class="text-emerald-500">Financeiro</span>
            </h2>
        </div>

        <div
            class="mt-2 w-full overflow-hidden bg-white px-8 py-8 shadow-2xl sm:max-w-md sm:rounded-2xl border border-gray-100 dark:border-gray-800 dark:bg-gray-800"
        >
            <slot />
        </div>
    </div>
</template>
