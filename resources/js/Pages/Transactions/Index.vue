<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    transactions: Array,
    categories: Array,
    creditCards: Array,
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

const activeTab = ref('extras');

const fixedTransactions = computed(() => props.transactions.filter(t => t.type.includes('fixed')));
const extraTransactions = computed(() => props.transactions.filter(t => t.type.includes('extra')));

const totalIncome = computed(() => props.transactions.filter(t => t.type.includes('income')).reduce((acc, t) => acc + parseFloat(t.amount), 0));
const totalExpense = computed(() => props.transactions.filter(t => t.type.includes('expense')).reduce((acc, t) => acc + parseFloat(t.amount), 0));
const balance = computed(() => totalIncome.value - totalExpense.value);

const changeMonth = (delta) => {
    let d = new Date(props.currentYear, props.currentMonth - 1 + delta, 1);
    router.get(route('transactions.index'), { month: d.getMonth() + 1, year: d.getFullYear() }, { preserveState: true, preserveScroll: true });
};

const goToCurrentMonth = () => {
    const now = new Date();
    if (props.currentMonth !== now.getMonth() + 1 || props.currentYear !== now.getFullYear()) {
        router.get(route('transactions.index'), { month: now.getMonth() + 1, year: now.getFullYear() }, { preserveState: true, preserveScroll: true });
    }
};

const exportToExcel = () => {
    window.location.href = route('transactions.export', { month: props.currentMonth, year: props.currentYear });
};

const isImportModalOpen = ref(false);
const importForm = useForm({
    file: null,
});

const handleFileUpload = (e) => {
    importForm.file = e.target.files[0];
};

const submitImport = () => {
    importForm.post(route('transactions.import'), {
        preserveScroll: true,
        onSuccess: () => {
            isImportModalOpen.value = false;
            importForm.reset();
        }
    });
};

const filters = ref({
    global: { value: null, matchMode: 'contains' },
});

const isModalOpen = ref(false);
const editingId = ref(null);

const confirmDeleteModalOpen = ref(false);
const deletingId = ref(null);

const form = useForm({
    type: 'fixed_expense',
    amount: '',
    description: '',
    category: '',
    transaction_date: new Date().toISOString().split('T')[0],
    end_date: '',
    credit_card_id: '',
    installments: 1,
});

const openModal = (transaction = null) => {
    if (transaction) {
        editingId.value = transaction.id;
        form.type = transaction.type;
        // Check if amount is string before replacing
        let parsedAmount = transaction.amount;
        if (typeof parsedAmount === 'string') {
            parsedAmount = parsedAmount.replace(',', '.');
        }
        form.amount = (parsedAmount !== null && parsedAmount !== undefined && parsedAmount !== '') ? Number(parsedAmount).toFixed(2) : '';
        form.description = transaction.description;
        form.category = transaction.category || '';
        form.transaction_date = transaction.transaction_date ? transaction.transaction_date.substring(0, 10) : '';
        form.end_date = transaction.end_date ? transaction.end_date.substring(0, 10) : '';
        form.credit_card_id = transaction.credit_card_id || '';
        form.installments = transaction.installments || 1;
    } else {
        editingId.value = null;
        form.reset();
        form.type = 'extra_expense'; // Força o Gasto Avulso como padrão
        form.transaction_date = new Date().toISOString().split('T')[0];
        form.end_date = '';
        form.installments = 1;
    }
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    form.reset();
    form.clearErrors();
};

const submit = () => {
    if (editingId.value) {
        form.put(route('transactions.update', editingId.value), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('transactions.store'), {
            onSuccess: () => closeModal(),
        });
    }
};

const confirmDelete = (id) => {
    deletingId.value = id;
    confirmDeleteModalOpen.value = true;
};

const deleteTransaction = () => {
    if (deletingId.value) {
        form.delete(route('transactions.destroy', deletingId.value), {
            onSuccess: () => {
                confirmDeleteModalOpen.value = false;
                deletingId.value = null;
            }
        });
    }
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
};

const getTypeLabel = (type) => {
    const map = {
        'fixed_income': 'Renda Fixa',
        'fixed_expense': 'Gasto Fixo',
        'extra_income': 'Renda Extra',
        'extra_expense': 'Gasto Extra'
    };
    return map[type] || type;
};

const getBadgeClass = (type) => {
    if (type.includes('income')) return 'bg-emerald-100 text-emerald-800';
    return 'bg-rose-100 text-rose-800';
};
</script>

<template>
    <Head title="Lançamentos Financeiros" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Lançamentos
                </h2>
                
                <div class="flex flex-col sm:flex-row items-center gap-4">
                    <div class="flex items-center gap-2">
                        <div class="flex items-center space-x-4 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 px-4 h-10">
                            <button @click="changeMonth(-1)" class="text-gray-500 hover:text-emerald-600 transition flex items-center h-full">
                                <i class="pi pi-chevron-left text-sm"></i>
                            </button>
                            <div class="flex items-center justify-center min-w-[160px] gap-2">
                                <span class="font-bold text-gray-700 dark:text-gray-200 capitalize">{{ currentMonthName }}</span>
                                <span :class="balance >= 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400'" class="text-[11px] px-2 py-0.5 rounded-full font-bold">
                                    {{ formatCurrency(balance) }}
                                </span>
                            </div>
                            <button @click="changeMonth(1)" class="text-gray-500 hover:text-emerald-600 transition flex items-center h-full">
                                <i class="pi pi-chevron-right text-sm"></i>
                            </button>
                        </div>

                        <button @click="goToCurrentMonth" class="h-10 px-3 flex items-center justify-center bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors" title="Mês Atual">
                            <i class="pi pi-calendar-times"></i>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button @click="isImportModalOpen = true" class="h-10 px-3 flex items-center justify-center bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg shadow-sm border border-blue-200 dark:border-blue-800 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors" title="Importar Extrato (CSV)">
                            <i class="pi pi-upload"></i>
                        </button>
                        <button @click="exportToExcel" class="h-10 px-3 flex items-center justify-center bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-lg shadow-sm border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition-colors" title="Exportar para Excel (CSV)">
                            <i class="pi pi-file-excel"></i>
                        </button>
                        <PrimaryButton @click="openModal()" class="h-10">Novo Lançamento</PrimaryButton>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                
                <!-- Summary Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex items-center">
                        <div class="p-3 rounded-full bg-emerald-100 text-emerald-600 mr-4">
                            <i class="pi pi-arrow-up-right text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Receitas do Mês</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ formatCurrency(totalIncome) }}</p>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex items-center">
                        <div class="p-3 rounded-full bg-rose-100 text-rose-600 mr-4">
                            <i class="pi pi-arrow-down-right text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Despesas do Mês</p>
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ formatCurrency(totalExpense) }}</p>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex items-center">
                        <div class="p-3 rounded-full mr-4" :class="balance >= 0 ? 'bg-indigo-100 text-indigo-600' : 'bg-orange-100 text-orange-600'">
                            <i class="pi pi-wallet text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Saldo Mensal</p>
                            <p class="text-2xl font-bold" :class="balance >= 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-orange-600 dark:text-orange-400'">
                                {{ formatCurrency(balance) }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Main Content Area -->
                <div class="bg-white shadow-sm sm:rounded-2xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700 overflow-hidden">
                    
                    <!-- Tabs -->
                    <div class="border-b border-gray-200 dark:border-gray-700 px-6 pt-4 bg-gray-50/50 dark:bg-gray-800/50">
                        <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                            <button @click="activeTab = 'extras'" 
                                :class="[activeTab === 'extras' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 hover:border-gray-300', 'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors duration-200']">
                                <i class="pi pi-list mr-2"></i> Lançamentos do Mês
                            </button>
                            <button @click="activeTab = 'fixed'" 
                                :class="[activeTab === 'fixed' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 hover:border-gray-300', 'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors duration-200']">
                                <i class="pi pi-calendar mr-2"></i> Fixos e Assinaturas
                            </button>
                        </nav>
                    </div>

                    <!-- Table: Extras -->
                    <div v-show="activeTab === 'extras'" class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Avulsos e Extras</h3>
                            <div class="relative">
                                <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                <input v-model="filters.global.value" type="text" placeholder="Pesquisar lançamentos..." class="pl-10 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm w-full sm:w-64" />
                            </div>
                        </div>

                        <DataTable :value="extraTransactions" paginator :rows="10" 
                                   dataKey="id" :rowsPerPageOptions="[5, 10, 20, 50]" 
                                   :filters="filters" globalFilterFields="['description', 'category', 'type', 'amount']"
                                   emptyMessage="Nenhum lançamento encontrado."
                                   class="p-datatable-sm">
                            
                            <Column field="transaction_date" header="Data" sortable>
                                <template #body="{ data }">
                                    <span class="text-gray-700 dark:text-gray-300 font-medium">
                                        {{ new Date(data.transaction_date).toLocaleDateString('pt-BR', { timeZone: 'UTC' }) }}
                                    </span>
                                </template>
                            </Column>
                            
                            <Column field="description" header="Descrição" sortable>
                                <template #body="{ data }">
                                    <div class="flex flex-col">
                                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ data.description }}</span>
                                        <span class="text-xs text-gray-500">{{ data.category || 'Sem Categoria' }}</span>
                                    </div>
                                </template>
                            </Column>
                            
                            <Column field="type" header="Tipo" sortable>
                                <template #body="{ data }">
                                    <span :class="['px-2.5 py-1 rounded-full text-xs font-semibold tracking-wide', getBadgeClass(data.type)]">
                                        {{ getTypeLabel(data.type) }}
                                    </span>
                                </template>
                            </Column>
                            
                            <Column field="amount" header="Valor" sortable>
                                <template #body="{ data }">
                                    <span :class="data.type.includes('income') ? 'text-emerald-600 font-bold' : 'text-rose-600 font-bold'">
                                        {{ data.type.includes('income') ? '+' : '-' }} {{ formatCurrency(data.amount) }}
                                    </span>
                                </template>
                            </Column>

                            <Column header="Resp.">
                                <template #body="{ data }">
                                    <span class="text-sm text-gray-500"><i class="pi pi-user mr-1 text-xs"></i>{{ data.user.name.split(' ')[0] }}</span>
                                </template>
                            </Column>
                            
                            <Column header="">
                                <template #body="{ data }">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openModal(data)" class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-gray-700 rounded-full transition-colors" title="Editar">
                                            <i class="pi pi-pencil"></i>
                                        </button>
                                        <button @click="confirmDelete(data.id)" class="p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-gray-700 rounded-full transition-colors" title="Excluir">
                                            <i class="pi pi-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </div>

                    <!-- Table: Fixed -->
                    <div v-show="activeTab === 'fixed'" class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Fixos e Recorrentes</h3>
                            <div class="relative">
                                <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                <input v-model="filters.global.value" type="text" placeholder="Pesquisar lançamentos..." class="pl-10 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm w-full sm:w-64" />
                            </div>
                        </div>

                        <DataTable :value="fixedTransactions" paginator :rows="10" 
                                   dataKey="id" :rowsPerPageOptions="[5, 10, 20, 50]" 
                                   :filters="filters" globalFilterFields="['description', 'category', 'type', 'amount']"
                                   emptyMessage="Nenhum lançamento fixo encontrado."
                                   class="p-datatable-sm">
                            
                            <Column field="transaction_date" header="Período" sortable>
                                <template #body="{ data }">
                                    <div class="flex flex-col">
                                        <span class="text-gray-700 dark:text-gray-300 font-medium text-sm">
                                            <i class="pi pi-play-circle text-xs text-emerald-500 mr-1"></i> {{ new Date(data.transaction_date).toLocaleDateString('pt-BR', { timeZone: 'UTC' }) }}
                                        </span>
                                        <span v-if="data.end_date" class="text-gray-500 text-sm mt-1">
                                            <i class="pi pi-stop-circle text-xs text-rose-500 mr-1"></i> {{ new Date(data.end_date).toLocaleDateString('pt-BR', { timeZone: 'UTC' }) }}
                                        </span>
                                        <span v-else class="text-indigo-500 text-xs mt-1 font-medium tracking-wide">
                                            <i class="pi pi-sync text-xs mr-1"></i> Contínuo
                                        </span>
                                    </div>
                                </template>
                            </Column>
                            
                            <Column field="description" header="Descrição" sortable>
                                <template #body="{ data }">
                                    <div class="flex flex-col">
                                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ data.description }}</span>
                                        <span class="text-xs text-gray-500">{{ data.category || 'Sem Categoria' }}</span>
                                    </div>
                                </template>
                            </Column>
                            
                            <Column field="type" header="Tipo" sortable>
                                <template #body="{ data }">
                                    <span :class="['px-2.5 py-1 rounded-full text-xs font-semibold tracking-wide', getBadgeClass(data.type)]">
                                        {{ getTypeLabel(data.type) }}
                                    </span>
                                </template>
                            </Column>
                            
                            <Column field="amount" header="Valor Mensal" sortable>
                                <template #body="{ data }">
                                    <span :class="data.type.includes('income') ? 'text-emerald-600 font-bold' : 'text-rose-600 font-bold'">
                                        {{ data.type.includes('income') ? '+' : '-' }} {{ formatCurrency(data.amount) }}
                                    </span>
                                </template>
                            </Column>

                            <Column header="Resp.">
                                <template #body="{ data }">
                                    <span class="text-sm text-gray-500"><i class="pi pi-user mr-1 text-xs"></i>{{ data.user.name.split(' ')[0] }}</span>
                                </template>
                            </Column>
                            
                            <Column header="">
                                <template #body="{ data }">
                                    <div class="flex justify-end gap-2">
                                        <button @click="openModal(data)" class="p-2 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-gray-700 rounded-full transition-colors" title="Editar">
                                            <i class="pi pi-pencil"></i>
                                        </button>
                                        <button @click="confirmDelete(data.id)" class="p-2 text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-gray-700 rounded-full transition-colors" title="Excluir">
                                            <i class="pi pi-trash"></i>
                                        </button>
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </div>

                </div>
            </div>
        </div>

        <Modal :show="isModalOpen" @close="closeModal" maxWidth="lg">
            <div class="p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">
                        {{ editingId ? 'Editar Lançamento' : 'Novo Lançamento' }}
                    </h2>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition">
                        <i class="pi pi-times text-lg"></i>
                    </button>
                </div>
                
                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Type Selection via Cards -->
                    <div>
                        <InputLabel value="Tipo de Lançamento" class="mb-3 font-semibold text-gray-700 dark:text-gray-300" />
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <!-- Gasto Avulso -->
                            <label class="relative cursor-pointer group">
                                <input type="radio" v-model="form.type" value="extra_expense" class="peer sr-only" />
                                <div class="h-full p-3 rounded-xl border-2 border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-gray-200 dark:hover:border-gray-600 transition-all peer-checked:border-rose-500 peer-checked:bg-rose-50 dark:peer-checked:bg-rose-900/20 text-center">
                                    <div class="w-8 h-8 mx-auto rounded-full bg-rose-100 dark:bg-rose-900/50 flex items-center justify-center text-rose-600 dark:text-rose-400 mb-2 transition-transform group-hover:scale-110">
                                        <i class="pi pi-shopping-cart"></i>
                                    </div>
                                    <p class="font-bold text-gray-900 dark:text-gray-100 text-xs">Gasto Avulso</p>
                                </div>
                            </label>
                            <!-- Renda Extra -->
                            <label class="relative cursor-pointer group">
                                <input type="radio" v-model="form.type" value="extra_income" class="peer sr-only" />
                                <div class="h-full p-3 rounded-xl border-2 border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-gray-200 dark:hover:border-gray-600 transition-all peer-checked:border-emerald-500 peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-900/20 text-center">
                                    <div class="w-8 h-8 mx-auto rounded-full bg-emerald-100 dark:bg-emerald-900/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400 mb-2 transition-transform group-hover:scale-110">
                                        <i class="pi pi-arrow-down"></i>
                                    </div>
                                    <p class="font-bold text-gray-900 dark:text-gray-100 text-xs">Renda Extra</p>
                                </div>
                            </label>
                            <!-- Gasto Fixo -->
                            <label class="relative cursor-pointer group">
                                <input type="radio" v-model="form.type" value="fixed_expense" class="peer sr-only" />
                                <div class="h-full p-3 rounded-xl border-2 border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-gray-200 dark:hover:border-gray-600 transition-all peer-checked:border-orange-500 peer-checked:bg-orange-50 dark:peer-checked:bg-orange-900/20 text-center">
                                    <div class="w-8 h-8 mx-auto rounded-full bg-orange-100 dark:bg-orange-900/50 flex items-center justify-center text-orange-600 dark:text-orange-400 mb-2 transition-transform group-hover:scale-110">
                                        <i class="pi pi-sync"></i>
                                    </div>
                                    <p class="font-bold text-gray-900 dark:text-gray-100 text-xs">Gasto Fixo</p>
                                </div>
                            </label>
                            <!-- Renda Fixa -->
                            <label class="relative cursor-pointer group">
                                <input type="radio" v-model="form.type" value="fixed_income" class="peer sr-only" />
                                <div class="h-full p-3 rounded-xl border-2 border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-gray-200 dark:hover:border-gray-600 transition-all peer-checked:border-blue-500 peer-checked:bg-blue-50 dark:peer-checked:bg-blue-900/20 text-center">
                                    <div class="w-8 h-8 mx-auto rounded-full bg-blue-100 dark:bg-blue-900/50 flex items-center justify-center text-blue-600 dark:text-blue-400 mb-2 transition-transform group-hover:scale-110">
                                        <i class="pi pi-briefcase"></i>
                                    </div>
                                    <p class="font-bold text-gray-900 dark:text-gray-100 text-xs">Renda Fixa</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/30 p-5 rounded-2xl border border-gray-100 dark:border-gray-700 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="amount" value="Valor (R$)" />
                                <div class="relative mt-1">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-gray-500 sm:text-sm">R$</span>
                                    </div>
                                    <TextInput id="amount" type="number" step="0.01" min="0.01" class="pl-10 block w-full text-lg font-bold" v-model="form.amount" required placeholder="0,00" />
                                </div>
                                <InputError class="mt-1" :message="form.errors.amount" />
                            </div>
                            <div>
                                <InputLabel for="transaction_date" value="Data da Transação" />
                                <TextInput id="transaction_date" type="date" class="mt-1 block w-full" v-model="form.transaction_date" required />
                                <InputError class="mt-1" :message="form.errors.transaction_date" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="description" value="Descrição" />
                            <TextInput id="description" type="text" class="mt-1 block w-full" v-model="form.description" required placeholder="Ex: Conta de Luz, Supermercado..." />
                            <InputError class="mt-1" :message="form.errors.description" />
                        </div>

                        <div>
                            <InputLabel for="category" value="Categoria" />
                            <div class="relative mt-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="pi pi-tag text-gray-400"></i>
                                </div>
                                <TextInput id="category" list="category_list" type="text" class="pl-10 block w-full" v-model="form.category" placeholder="Deixe vazio para auto-categorizar" />
                                <datalist id="category_list">
                                    <option v-for="cat in categories" :key="cat" :value="cat"></option>
                                </datalist>
                            </div>
                            <InputError class="mt-1" :message="form.errors.category" />
                        </div>
                    </div>

                    <!-- Configurações de Recorrência -->
                    <div v-if="form.type === 'fixed_income' || form.type === 'fixed_expense'" class="bg-orange-50/50 dark:bg-orange-900/10 p-5 rounded-2xl border border-orange-100 dark:border-orange-900/30">
                        <div class="flex items-start gap-3">
                            <i class="pi pi-info-circle text-orange-500 mt-0.5"></i>
                            <div class="w-full">
                                <InputLabel for="end_date" value="Data de Fim (Opcional)" class="text-orange-700 dark:text-orange-400" />
                                <p class="text-xs text-orange-600/70 dark:text-orange-500/70 mb-2">Se deixar vazio, este lançamento repetirá para sempre.</p>
                                <TextInput id="end_date" type="date" class="block w-full border-orange-200 dark:border-orange-800 focus:border-orange-500 focus:ring-orange-500" v-model="form.end_date" />
                                <InputError class="mt-1" :message="form.errors.end_date" />
                            </div>
                        </div>
                    </div>

                    <!-- Configurações de Cartão de Crédito -->
                    <div v-if="form.type === 'extra_expense' && creditCards.length > 0" class="bg-indigo-50/50 dark:bg-indigo-900/10 p-5 rounded-2xl border border-indigo-100 dark:border-indigo-900/30 space-y-4">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="pi pi-credit-card text-indigo-500"></i>
                            <h3 class="font-semibold text-indigo-900 dark:text-indigo-300">Pagamento com Cartão</h3>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="credit_card_id" value="Forma de Pagamento" class="text-indigo-700 dark:text-indigo-400" />
                                <select id="credit_card_id" v-model="form.credit_card_id" class="mt-1 block w-full border-indigo-200 dark:border-indigo-800 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">Débito / Conta Corrente</option>
                                    <option v-for="card in creditCards" :key="card.id" :value="card.id">
                                        {{ card.name }}
                                    </option>
                                </select>
                            </div>
                            <div v-if="form.credit_card_id">
                                <InputLabel for="installments" value="Parcelas" class="text-indigo-700 dark:text-indigo-400" />
                                <select id="installments" v-model="form.installments" class="mt-1 block w-full border-indigo-200 dark:border-indigo-800 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option v-for="i in 36" :key="i" :value="i">{{ i }}x {{ i === 1 ? '(À vista)' : '' }}</option>
                                </select>
                            </div>
                        </div>
                        
                        <div v-if="form.credit_card_id && form.installments > 1" class="text-sm text-indigo-600 dark:text-indigo-400 font-medium bg-indigo-100/50 dark:bg-indigo-900/30 p-3 rounded-lg flex items-start gap-2">
                            <i class="pi pi-calculator mt-0.5"></i>
                            <span>Serão criados {{ form.installments }} lançamentos de {{ formatCurrency(form.amount / form.installments) }} para as faturas seguintes.</span>
                        </div>
                    </div>

                    <div class="pt-4 flex justify-end gap-3">
                        <button type="button" @click="closeModal" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            Cancelar
                        </button>
                        <PrimaryButton :disabled="form.processing" class="!rounded-xl px-6">
                            {{ editingId ? 'Salvar Alterações' : 'Criar Lançamento' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>
        <Modal :show="confirmDeleteModalOpen" @close="confirmDeleteModalOpen = false" maxWidth="sm">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600">
                        <i class="pi pi-exclamation-triangle text-xl"></i>
                    </div>
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Excluir Lançamento
                    </h2>
                </div>
                
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Tem certeza que deseja excluir este lançamento? Esta ação não pode ser desfeita.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="confirmDeleteModalOpen = false" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                        Cancelar
                    </button>
                    <DangerButton :disabled="form.processing" @click="deleteTransaction">
                        Excluir
                    </DangerButton>
                </div>
            </div>
        </Modal>

        <!-- Import Modal -->
        <Modal :show="isImportModalOpen" @close="isImportModalOpen = false" maxWidth="md">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                    Importar Extrato (CSV)
                </h2>
                <div class="text-sm text-gray-500 mb-4">
                    Selecione um arquivo CSV com suas transações. O sistema tentará categorizá-las automaticamente! <br>
                    <strong>Formato esperado:</strong> Data, Descrição, Valor.
                </div>
                <form @submit.prevent="submitImport" class="space-y-4">
                    <div>
                        <input type="file" accept=".csv,.txt" @change="handleFileUpload" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-gray-700 dark:file:text-gray-300" required />
                        <InputError class="mt-2" :message="importForm.errors.file" />
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="isImportModalOpen = false" class="mr-3 inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                            Cancelar
                        </button>
                        <PrimaryButton :disabled="importForm.processing || !importForm.file">
                            Importar
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>