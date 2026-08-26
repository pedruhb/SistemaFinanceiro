<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import Chart from 'primevue/chart';

const props = defineProps({
    currentYear: Number,
    chartMonthly: Object,
    expensesByCategory: Array,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
};

const changeYear = (delta) => {
    router.get(route('reports.annual'), { year: props.currentYear + delta }, { preserveState: true, preserveScroll: true });
};

// Line Chart (Monthly Income vs Expense)
const lineChartData = {
    labels: props.chartMonthly.labels,
    datasets: [
        {
            label: 'Receitas',
            data: props.chartMonthly.income,
            borderColor: '#10b981', // emerald-500
            tension: 0.4,
            backgroundColor: 'rgba(16, 185, 129, 0.1)',
            fill: true
        },
        {
            label: 'Despesas',
            data: props.chartMonthly.expense,
            borderColor: '#f43f5e', // rose-500
            tension: 0.4,
            backgroundColor: 'rgba(244, 63, 94, 0.1)',
            fill: true
        }
    ]
};

const lineChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'top',
            labels: { color: '#9ca3af' }
        }
    },
    scales: {
        x: { ticks: { color: '#9ca3af' }, grid: { color: 'rgba(156, 163, 175, 0.2)' } },
        y: { ticks: { color: '#9ca3af' }, grid: { color: 'rgba(156, 163, 175, 0.2)' } }
    }
};

// Pie Chart (Categories)
const generateColors = (count) => {
    const colors = ['#6366f1', '#8b5cf6', '#ec4899', '#f43f5e', '#f97316', '#f59e0b', '#eab308', '#84cc16', '#22c55e', '#10b981', '#14b8a6', '#06b6d4', '#0ea5e9', '#3b82f6', '#2563eb'];
    let result = [];
    for (let i = 0; i < count; i++) {
        result.push(colors[i % colors.length]);
    }
    return result;
};

const pieChartData = {
    labels: (props.expensesByCategory || []).map(c => c.category),
    datasets: [
        {
            data: (props.expensesByCategory || []).map(c => c.total),
            backgroundColor: generateColors((props.expensesByCategory || []).length),
            hoverBackgroundColor: generateColors((props.expensesByCategory || []).length)
        }
    ]
};

const pieChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'right',
            labels: { color: '#9ca3af' }
        }
    }
};
</script>

<template>
    <Head title="Relatório Anual" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Relatório Anual
                </h2>

                <div class="flex items-center space-x-4 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 px-4 h-10">
                    <button @click="changeYear(-1)" class="text-gray-500 hover:text-indigo-600 transition flex items-center h-full">
                        <i class="pi pi-chevron-left text-sm"></i>
                    </button>
                    <div class="flex items-center justify-center min-w-[100px] gap-2">
                        <span class="font-bold text-gray-700 dark:text-gray-200">{{ currentYear }}</span>
                    </div>
                    <button @click="changeYear(1)" class="text-gray-500 hover:text-indigo-600 transition flex items-center h-full">
                        <i class="pi pi-chevron-right text-sm"></i>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-8">
                
                <!-- Monthly Chart -->
                <div class="bg-white shadow-sm sm:rounded-2xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-6">Receitas vs Despesas ao longo do ano</h3>
                    <div class="h-[400px]">
                        <Chart type="line" :data="lineChartData" :options="lineChartOptions" class="h-full w-full" />
                    </div>
                </div>

                <!-- Categories Chart -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div class="bg-white shadow-sm sm:rounded-2xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700 p-6">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-6">Despesas por Categoria</h3>
                        <div v-if="(expensesByCategory || []).length > 0" class="h-[300px]">
                            <Chart type="pie" :data="pieChartData" :options="pieChartOptions" class="h-full w-full" />
                        </div>
                        <div v-else class="text-center py-12 text-gray-500">
                            Nenhuma despesa registrada neste ano.
                        </div>
                    </div>

                    <!-- Top Categories Table -->
                    <div class="bg-white shadow-sm sm:rounded-2xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700 p-6">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-6">Maiores Gastos</h3>
                        <div class="space-y-4">
                            <div v-for="(cat, index) in (expensesByCategory || []).slice(0, 5)" :key="cat.category" class="flex justify-between items-center p-3 rounded-lg bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs" :style="`background-color: ${pieChartData.datasets[0].backgroundColor[index]}20; color: ${pieChartData.datasets[0].backgroundColor[index]}`">
                                        {{ index + 1 }}
                                    </div>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ cat.category }}</span>
                                </div>
                                <span class="font-bold text-rose-600 dark:text-rose-400">{{ formatCurrency(cat.total) }}</span>
                            </div>
                            
                            <div v-if="(expensesByCategory || []).length === 0" class="text-center py-8 text-gray-500">
                                Sem dados para exibir.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>