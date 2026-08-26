<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    card: Object,
    transactions: Array,
    total: Number,
    currentMonth: Number,
    currentYear: Number,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
};

const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('pt-BR', { timeZone: 'UTC' });
};

const monthNames = [
    'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
    'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'
];

const changeMonth = (delta) => {
    let newMonth = props.currentMonth + delta;
    let newYear = props.currentYear;

    if (newMonth > 12) {
        newMonth = 1;
        newYear++;
    } else if (newMonth < 1) {
        newMonth = 12;
        newYear--;
    }

    router.get(route('credit_cards.invoice', props.card.id), { month: newMonth, year: newYear }, {
        preserveState: true,
        preserveScroll: true
    });
};

const goToCurrentMonth = () => {
    const now = new Date();
    router.get(route('credit_cards.invoice', props.card.id), { month: now.getMonth() + 1, year: now.getFullYear() }, {
        preserveState: true,
        preserveScroll: true
    });
};
</script>

<template>
    <Head :title="`Fatura - ${card.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('credit_cards.index')" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full transition text-gray-500">
                    <i class="pi pi-arrow-left"></i>
                </Link>
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Fatura: {{ card.name }}
                </h2>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl sm:px-6 lg:px-8 space-y-6">
                
                <!-- Month Navigation -->
                <div class="flex flex-col sm:flex-row justify-between items-center bg-white dark:bg-gray-800 p-4 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 gap-4">
                    <div class="flex items-center gap-4">
                        <button @click="changeMonth(-1)" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                            <i class="pi pi-chevron-left text-gray-600 dark:text-gray-400"></i>
                        </button>
                        
                        <div class="flex items-center gap-3 min-w-[160px] justify-center">
                            <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wide">
                                {{ monthNames[currentMonth - 1] }} {{ currentYear }}
                            </h3>
                        </div>

                        <button @click="changeMonth(1)" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                            <i class="pi pi-chevron-right text-gray-600 dark:text-gray-400"></i>
                        </button>
                    </div>

                    <div class="flex items-center gap-3">
                        <button @click="goToCurrentMonth" class="px-4 h-10 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-sm font-medium transition flex items-center">
                            Mês Atual
                        </button>
                    </div>
                </div>

                <!-- Invoice Summary -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl p-6 border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col md:flex-row items-center justify-between gap-6 relative overflow-hidden">
                    <div class="absolute right-0 top-0 w-32 h-full opacity-10 pointer-events-none" :style="{ backgroundColor: card.color }"></div>
                    
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Total da Fatura</p>
                        <h2 class="text-4xl font-black text-gray-900 dark:text-gray-100">{{ formatCurrency(total) }}</h2>
                        <p class="text-xs text-gray-400 mt-2">Vencimento: Dia {{ card.due_day }} | Fechamento: Dia {{ card.closing_day }}</p>
                    </div>
                    
                    <div class="flex gap-4">
                        <div class="text-center p-4 bg-gray-50 dark:bg-gray-900 rounded-xl min-w-[120px]">
                            <p class="text-xs text-gray-500 uppercase tracking-wider mb-1">Limite Total</p>
                            <p class="font-bold text-gray-800 dark:text-gray-200">{{ formatCurrency(card.limit) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Transactions List -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
                        <h3 class="font-medium text-gray-800 dark:text-gray-200">Compras do Mês</h3>
                    </div>

                    <div v-if="transactions.length === 0" class="p-8 text-center">
                        <i class="pi pi-receipt text-3xl text-gray-300 dark:text-gray-600 mb-3"></i>
                        <p class="text-gray-500">Nenhuma compra registrada nesta fatura.</p>
                    </div>

                    <div v-else class="divide-y divide-gray-100 dark:divide-gray-700">
                        <div v-for="t in transactions" :key="t.id" class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center" 
                                     :class="t.type === 'extra_income' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'">
                                    <i class="pi" :class="t.type === 'extra_income' ? 'pi-arrow-down' : 'pi-shopping-bag'"></i>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900 dark:text-gray-100">{{ t.description }}</p>
                                    <div class="flex items-center gap-2 text-xs text-gray-500 mt-0.5">
                                        <span>{{ formatDate(t.transaction_date) }}</span>
                                        <span v-if="t.category" class="px-2 py-0.5 bg-gray-100 dark:bg-gray-700 rounded-full">{{ t.category }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-bold" :class="t.type === 'extra_income' ? 'text-emerald-500' : 'text-gray-900 dark:text-gray-100'">
                                    {{ t.type === 'extra_income' ? '+' : '' }}{{ formatCurrency(t.amount) }}
                                </p>
                                <p v-if="t.installments > 1" class="text-xs text-gray-400 mt-0.5">
                                    {{ t.installment_number }}/{{ t.installments }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>