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

const props = defineProps({
    budgets: Array,
    goals: Array,
    categories: Array,
    currentMonth: Number,
    currentYear: Number,
});

const availableCategories = computed(() => {
    return props.categories.filter(cat => !props.budgets.some(b => b.category === cat));
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
};

// Modals State
const isBudgetModalOpen = ref(false);
const isGoalModalOpen = ref(false);
const isAddFundsModalOpen = ref(false);
const confirmDeleteBudgetModalOpen = ref(false);
const confirmDeleteGoalModalOpen = ref(false);
const editingGoalId = ref(null);
const addingFundsGoalId = ref(null);
const deletingBudgetId = ref(null);
const deletingGoalId = ref(null);

// Forms
const budgetForm = useForm({
    category: '',
    amount: '',
});

const goalForm = useForm({
    name: '',
    target_amount: '',
    current_amount: 0,
    deadline: '',
    color: '#6366f1',
});

const fundsForm = useForm({
    amount: '',
});

// Budget Methods
const openBudgetModal = () => {
    budgetForm.reset();
    isBudgetModalOpen.value = true;
};

const submitBudget = () => {
    budgetForm.post(route('planning.budgets.store'), {
        onSuccess: () => {
            isBudgetModalOpen.value = false;
        }
    });
};

const confirmDeleteBudget = (id) => {
    deletingBudgetId.value = id;
    confirmDeleteBudgetModalOpen.value = true;
};

const deleteBudget = () => {
    if (deletingBudgetId.value) {
        router.delete(route('planning.budgets.destroy', deletingBudgetId.value), {
            onSuccess: () => {
                confirmDeleteBudgetModalOpen.value = false;
                deletingBudgetId.value = null;
            }
        });
    }
};

// Goal Methods
const openGoalModal = (goal = null) => {
    if (goal) {
        editingGoalId.value = goal.id;
        goalForm.name = goal.name;
        goalForm.target_amount = goal.target_amount ? Number(goal.target_amount).toFixed(2) : '';
        goalForm.current_amount = goal.current_amount ? Number(goal.current_amount).toFixed(2) : 0;
        goalForm.deadline = goal.deadline ? goal.deadline.substring(0, 10) : '';
        goalForm.color = goal.color;
    } else {
        editingGoalId.value = null;
        goalForm.reset();
    }
    isGoalModalOpen.value = true;
};

const submitGoal = () => {
    if (editingGoalId.value) {
        goalForm.put(route('planning.goals.update', editingGoalId.value), {
            onSuccess: () => isGoalModalOpen.value = false,
        });
    } else {
        goalForm.post(route('planning.goals.store'), {
            onSuccess: () => isGoalModalOpen.value = false,
        });
    }
};

const confirmDeleteGoal = (id) => {
    deletingGoalId.value = id;
    confirmDeleteGoalModalOpen.value = true;
};

const deleteGoal = () => {
    if (deletingGoalId.value) {
        router.delete(route('planning.goals.destroy', deletingGoalId.value), {
            onSuccess: () => {
                confirmDeleteGoalModalOpen.value = false;
                deletingGoalId.value = null;
            }
        });
    }
};

const openAddFundsModal = (id) => {
    addingFundsGoalId.value = id;
    fundsForm.reset();
    isAddFundsModalOpen.value = true;
};

const submitAddFunds = () => {
    fundsForm.post(route('planning.goals.funds', addingFundsGoalId.value), {
        onSuccess: () => isAddFundsModalOpen.value = false,
    });
};

const getProjection = (goal) => {
    const current = Number(goal.current_amount) || 0;
    const target = Number(goal.target_amount) || 0;

    if (current >= target) {
        return { text: 'Meta concluída! 🎉', color: 'text-emerald-500', icon: 'pi-check-circle' };
    }
    
    if (!goal.deadline) {
        return { 
            text: `Faltam ${formatCurrency(target - current)}`, 
            color: 'text-gray-500 dark:text-gray-400',
            icon: 'pi-info-circle'
        };
    }

    const today = new Date();
    const deadline = new Date(goal.deadline);
    
    if (today > deadline) {
        return { text: 'Prazo encerrado', color: 'text-rose-500', icon: 'pi-exclamation-circle' };
    }

    const diffTime = Math.abs(deadline - today);
    const diffMonths = Math.ceil(diffTime / (1000 * 60 * 60 * 24 * 30));
    
    if (diffMonths === 0) {
        return { 
            text: `Falta ${formatCurrency(target - current)} para este mês!`, 
            color: 'text-orange-500',
            icon: 'pi-clock'
        };
    }

    const monthlyNeeded = (target - current) / diffMonths;
    return { 
        text: `Guarde ${formatCurrency(monthlyNeeded)}/mês para atingir a meta`, 
        color: 'text-indigo-500 dark:text-indigo-400',
        icon: 'pi-chart-line'
    };
};

</script>

<template>
    <Head title="Planejamento" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Planejamento & Metas
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-8">

                <!-- Budgets Section -->
                <div class="bg-white shadow-sm sm:rounded-2xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700 p-6">
                    <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400">
                                <i class="pi pi-chart-pie text-xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Orçamentos por Categoria</h3>
                        </div>
                        <PrimaryButton @click="openBudgetModal">Novo Orçamento</PrimaryButton>
                    </div>

                    <div v-if="budgets.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
                        Você ainda não definiu nenhum limite de gastos por categoria.
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div v-for="budget in budgets" :key="budget.id" class="p-4 rounded-xl border border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                            <div class="flex justify-between items-center mb-2">
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ budget.category }}</span>
                                <button @click="confirmDeleteBudget(budget.id)" class="text-rose-500 hover:text-rose-700 transition" title="Remover">
                                    <i class="pi pi-times"></i>
                                </button>
                            </div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="text-gray-600 dark:text-gray-400">Gasto: {{ formatCurrency(budget.spent) }}</span>
                                <span class="text-gray-600 dark:text-gray-400">Limite: {{ formatCurrency(budget.amount) }}</span>
                            </div>
                            <!-- Progress Bar -->
                            <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 overflow-hidden">
                                <div class="h-2.5 rounded-full" 
                                     :class="budget.percentage >= 100 ? 'bg-rose-600' : (budget.percentage >= 80 ? 'bg-orange-500' : 'bg-emerald-500')"
                                     :style="`width: ${budget.percentage}%`">
                                </div>
                            </div>
                            <p class="text-xs mt-2 text-right" :class="budget.percentage >= 100 ? 'text-rose-600 font-bold' : 'text-gray-500'">
                                {{ budget.percentage.toFixed(1) }}% consumido
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Goals Section -->
                <div class="bg-white shadow-sm sm:rounded-2xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700 p-6">
                    <div class="flex justify-between items-center mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                                <i class="pi pi-star text-xl"></i>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Metas Familiares</h3>
                        </div>
                        <PrimaryButton @click="openGoalModal()">Nova Meta</PrimaryButton>
                    </div>

                    <div v-if="goals.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
                        Nenhuma meta cadastrada ainda. Que tal planejar a próxima viagem?
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div v-for="goal in goals" :key="goal.id" class="p-5 rounded-xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm relative overflow-hidden group">
                            
                            <!-- Header & Actions -->
                            <div class="flex justify-between items-start mb-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-4 h-4 rounded-full" :style="{ backgroundColor: goal.color }"></div>
                                    <h4 class="font-bold text-gray-800 dark:text-gray-200">{{ goal.name }}</h4>
                                </div>
                                <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition">
                                    <button @click="openGoalModal(goal)" class="text-indigo-500 hover:text-indigo-700">
                                        <i class="pi pi-pencil"></i>
                                    </button>
                                    <button @click="confirmDeleteGoal(goal.id)" class="text-rose-500 hover:text-rose-700">
                                        <i class="pi pi-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="text-2xl font-black text-gray-900 dark:text-white mb-1">
                                {{ formatCurrency(goal.current_amount) }}
                            </div>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                                de {{ formatCurrency(goal.target_amount) }}
                            </div>

                            <!-- Progress -->
                            <div class="w-full bg-gray-100 rounded-full h-2 dark:bg-gray-700 mb-2">
                                <div class="h-2 rounded-full transition-all duration-500" 
                                     :style="{ width: `${Math.min(100, (goal.current_amount / goal.target_amount) * 100)}%`, backgroundColor: goal.color }">
                                </div>
                            </div>
                            
                            <!-- Projection -->
                            <div class="text-[11px] font-medium mb-4 flex items-center gap-1" :class="getProjection(goal).color">
                                <i class="pi" :class="getProjection(goal).icon"></i>
                                <span>{{ getProjection(goal).text }}</span>
                            </div>

                            <!-- Footer -->
                            <div class="flex justify-between items-center">
                                <span v-if="goal.deadline" class="text-xs text-gray-500">
                                    <i class="pi pi-calendar mr-1"></i> {{ new Date(goal.deadline).toLocaleDateString('pt-BR', { timeZone: 'UTC' }) }}
                                </span>
                                <span v-else class="text-xs text-gray-500">Sem prazo</span>

                                <button @click="openAddFundsModal(goal.id)" class="text-xs font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/30 dark:text-emerald-400 px-3 py-1.5 rounded-lg hover:bg-emerald-100 transition">
                                    + Adicionar Valor
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Budget Modal -->
        <Modal :show="isBudgetModalOpen" @close="isBudgetModalOpen = false" maxWidth="md">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                    Definir Orçamento Mensal
                </h2>
                <form @submit.prevent="submitBudget" class="space-y-4">
                    <div>
                        <InputLabel for="budget_category" value="Categoria" />
                        <select id="budget_category" v-model="budgetForm.category" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required :disabled="availableCategories.length === 0">
                            <option value="" disabled>
                                {{ availableCategories.length === 0 ? 'Todas as categorias já possuem orçamento' : 'Selecione uma categoria' }}
                            </option>
                            <option v-for="cat in availableCategories" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                        <InputError class="mt-2" :message="budgetForm.errors.category" />
                    </div>
                    <div>
                        <InputLabel for="budget_amount" value="Limite Máximo (R$)" />
                        <TextInput id="budget_amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" v-model="budgetForm.amount" required />
                        <InputError class="mt-2" :message="budgetForm.errors.amount" />
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="isBudgetModalOpen = false" class="mr-3 inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                            Cancelar
                        </button>
                        <PrimaryButton :disabled="budgetForm.processing">Salvar</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Goal Modal -->
        <Modal :show="isGoalModalOpen" @close="isGoalModalOpen = false" maxWidth="md">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                    {{ editingGoalId ? 'Editar Meta' : 'Nova Meta' }}
                </h2>
                <form @submit.prevent="submitGoal" class="space-y-4">
                    <div>
                        <InputLabel for="goal_name" value="Nome da Meta" />
                        <TextInput id="goal_name" type="text" class="mt-1 block w-full" v-model="goalForm.name" required placeholder="Ex: Viagem Disney" />
                        <InputError class="mt-2" :message="goalForm.errors.name" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="target_amount" value="Valor Alvo (R$)" />
                            <TextInput id="target_amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" v-model="goalForm.target_amount" required />
                        </div>
                        <div>
                            <InputLabel for="current_amount" value="Valor Já Guardado" />
                            <TextInput id="current_amount" type="number" step="0.01" min="0" class="mt-1 block w-full" v-model="goalForm.current_amount" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="deadline" value="Prazo (Opcional)" />
                            <TextInput id="deadline" type="date" class="mt-1 block w-full" v-model="goalForm.deadline" />
                        </div>
                        <div>
                            <InputLabel for="color" value="Cor" />
                            <input id="color" type="color" class="mt-1 block w-full h-10 p-1 rounded-md border border-gray-300 dark:border-gray-700" v-model="goalForm.color" />
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="isGoalModalOpen = false" class="mr-3 inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                            Cancelar
                        </button>
                        <PrimaryButton :disabled="goalForm.processing">Salvar</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Add Funds Modal -->
        <Modal :show="isAddFundsModalOpen" @close="isAddFundsModalOpen = false" maxWidth="sm">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                    Adicionar Valor à Meta
                </h2>
                <form @submit.prevent="submitAddFunds" class="space-y-4">
                    <div>
                        <InputLabel for="add_amount" value="Valor (R$)" />
                        <TextInput id="add_amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" v-model="fundsForm.amount" required />
                        <InputError class="mt-2" :message="fundsForm.errors.amount" />
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="isAddFundsModalOpen = false" class="mr-3 inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                            Cancelar
                        </button>
                        <PrimaryButton :disabled="fundsForm.processing">Adicionar</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Delete Budget Modal -->
        <Modal :show="confirmDeleteBudgetModalOpen" @close="confirmDeleteBudgetModalOpen = false" maxWidth="sm">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600">
                        <i class="pi pi-exclamation-triangle text-xl"></i>
                    </div>
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Remover Orçamento
                    </h2>
                </div>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Tem certeza que deseja remover este limite de orçamento? Isso não excluirá seus lançamentos.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="confirmDeleteBudgetModalOpen = false" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                        Cancelar
                    </button>
                    <DangerButton @click="deleteBudget">
                        Remover
                    </DangerButton>
                </div>
            </div>
        </Modal>

        <!-- Delete Goal Modal -->
        <Modal :show="confirmDeleteGoalModalOpen" @close="confirmDeleteGoalModalOpen = false" maxWidth="sm">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600">
                        <i class="pi pi-exclamation-triangle text-xl"></i>
                    </div>
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Excluir Meta
                    </h2>
                </div>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Tem certeza que deseja excluir esta meta? Esta ação não pode ser desfeita.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="confirmDeleteGoalModalOpen = false" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                        Cancelar
                    </button>
                    <DangerButton @click="deleteGoal">
                        Excluir
                    </DangerButton>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
