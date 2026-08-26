<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Chart from 'primevue/chart';
import { computed } from 'vue';

const props = defineProps({
    personal: Object,
    family: Object,
    activeProfileType: String,
    currentMonth: Number,
    currentYear: Number,
});

const monthNames = [
    'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
    'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
];

const currentMonthName = computed(() => {
    return `${monthNames[props.currentMonth - 1]} ${props.currentYear}`;
});

const changeMonth = (delta) => {
    let d = new Date(props.currentYear, props.currentMonth - 1 + delta, 1);
    router.get(route('dashboard'), { month: d.getMonth() + 1, year: d.getFullYear() }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value || 0);
};

const setChartData = (stats) => {
    if (!stats) return null;
    return {
        labels: ['Receitas Fixas', 'Despesas Fixas', 'Receitas Extras', 'Despesas Extras'],
        datasets: [
            {
                data: [stats.fixedIncome, stats.fixedExpense, stats.extraIncome, stats.extraExpense],
                backgroundColor: ['#10b981', '#f43f5e', '#34d399', '#fb7185'],
                hoverBackgroundColor: ['#059669', '#e11d48', '#10b981', '#f43f5e']
            }
        ]
    };
};

const setCategoryChart = (categories) => {
    if (!categories || categories.length === 0) return null;
    return {
        labels: categories.map(c => c.name),
        datasets: [
            {
                data: categories.map(c => c.amount),
                backgroundColor: ['#3b82f6', '#8b5cf6', '#a855f7', '#d946ef', '#ec4899', '#f43f5e', '#f97316'],
            }
        ]
    };
};

const chartOptions = {
    plugins: {
        legend: {
            labels: {
                color: '#9ca3af'
            }
        }
    }
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Dashboard Financeiro
                </h2>
                
                <div class="flex items-center space-x-4 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 px-4 py-2">
                    <button @click="changeMonth(-1)" class="text-gray-500 hover:text-emerald-600 transition">
                        <i class="pi pi-chevron-left text-sm"></i>
                    </button>
                    <span class="font-bold text-gray-700 dark:text-gray-200 min-w-[120px] text-center capitalize">{{ currentMonthName }}</span>
                    <button @click="changeMonth(1)" class="text-gray-500 hover:text-emerald-600 transition">
                        <i class="pi pi-chevron-right text-sm"></i>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                
                <!-- Personal Stats -->
                <div v-if="activeProfileType === 'personal' && personal" class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h3 class="text-lg font-bold mb-4 border-b pb-2 border-gray-200 dark:border-gray-700">Resumo Pessoal</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div class="p-4 bg-emerald-50 dark:bg-emerald-900/20 rounded-lg border border-emerald-100 dark:border-emerald-800">
                                <p class="text-sm text-emerald-600 dark:text-emerald-400 font-semibold">Total de Receitas</p>
                                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">{{ formatCurrency(personal.totalIncome) }}</p>
                            </div>
                            <div class="p-4 bg-rose-50 dark:bg-rose-900/20 rounded-lg border border-rose-100 dark:border-rose-800">
                                <p class="text-sm text-rose-600 dark:text-rose-400 font-semibold">Total de Despesas</p>
                                <p class="text-2xl font-bold text-rose-700 dark:text-rose-300">{{ formatCurrency(personal.totalExpense) }}</p>
                            </div>
                            <div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg border border-indigo-100 dark:border-indigo-800">
                                <p class="text-sm text-indigo-600 dark:text-indigo-400 font-semibold">Saldo Pessoal</p>
                                <p class="text-2xl font-bold text-indigo-700 dark:text-indigo-300">{{ formatCurrency(personal.balance) }}</p>
                            </div>
                        </div>

                        <div class="w-full md:w-1/2 mx-auto flex justify-center" v-if="personal.totalIncome > 0 || personal.totalExpense > 0">
                            <Chart type="pie" :data="setChartData(personal)" :options="chartOptions" class="w-full max-w-md" />
                        </div>
                    </div>
                </div>

                <!-- Family Stats -->
                <div v-if="activeProfileType === 'family' && family" class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <h3 class="text-lg font-bold mb-4 border-b pb-2 border-gray-200 dark:border-gray-700">Visão Geral da Família</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div class="p-4 bg-emerald-50 dark:bg-emerald-900/20 rounded-lg border border-emerald-100 dark:border-emerald-800">
                                <p class="text-sm text-emerald-600 dark:text-emerald-400 font-semibold">Total de Receitas</p>
                                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">{{ formatCurrency(family.totalIncome) }}</p>
                            </div>
                            <div class="p-4 bg-rose-50 dark:bg-rose-900/20 rounded-lg border border-rose-100 dark:border-rose-800">
                                <p class="text-sm text-rose-600 dark:text-rose-400 font-semibold">Total de Despesas</p>
                                <p class="text-2xl font-bold text-rose-700 dark:text-rose-300">{{ formatCurrency(family.totalExpense) }}</p>
                            </div>
                            <div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg border border-indigo-100 dark:border-indigo-800">
                                <p class="text-sm text-indigo-600 dark:text-indigo-400 font-semibold">Saldo Familiar</p>
                                <p class="text-2xl font-bold text-indigo-700 dark:text-indigo-300">{{ formatCurrency(family.balance) }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div v-if="family.totalIncome > 0 || family.totalExpense > 0" class="flex flex-col items-center">
                                <h4 class="text-sm font-semibold mb-2">Composição</h4>
                                <Chart type="pie" :data="setChartData(family)" :options="chartOptions" class="w-full max-w-sm" />
                            </div>
                            
                            <div v-if="family.categories && family.categories.length > 0" class="flex flex-col items-center">
                                <h4 class="text-sm font-semibold mb-2">Despesas por Categoria</h4>
                                <Chart type="doughnut" :data="setCategoryChart(family.categories)" :options="chartOptions" class="w-full max-w-sm" />
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>