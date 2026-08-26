<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    cards: Array,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
};

const isModalOpen = ref(false);
const confirmDeleteModalOpen = ref(false);
const editingCardId = ref(null);
const deletingCardId = ref(null);

const form = useForm({
    name: '',
    limit: '',
    closing_day: '',
    due_day: '',
    color: '#6366f1',
});

const openModal = (card = null) => {
    if (card) {
        editingCardId.value = card.id;
        form.name = card.name;
        form.limit = card.limit;
        form.closing_day = card.closing_day;
        form.due_day = card.due_day;
        form.color = card.color;
    } else {
        editingCardId.value = null;
        form.reset();
    }
    isModalOpen.value = true;
};

const submit = () => {
    if (editingCardId.value) {
        form.put(route('credit_cards.update', editingCardId.value), {
            onSuccess: () => isModalOpen.value = false,
        });
    } else {
        form.post(route('credit_cards.store'), {
            onSuccess: () => isModalOpen.value = false,
        });
    }
};

const confirmDelete = (id) => {
    deletingCardId.value = id;
    confirmDeleteModalOpen.value = true;
};

const deleteCard = () => {
    if (deletingCardId.value) {
        router.delete(route('credit_cards.destroy', deletingCardId.value), {
            onSuccess: () => {
                confirmDeleteModalOpen.value = false;
                deletingCardId.value = null;
            }
        });
    }
};
</script>

<template>
    <Head title="Cartões de Crédito" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Cartões de Crédito
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-8">
                
                <div class="flex justify-between items-center px-4 sm:px-0">
                    <p class="text-gray-600 dark:text-gray-400 text-sm">Gerencie seus cartões e acompanhe os limites.</p>
                    <PrimaryButton @click="openModal()">Novo Cartão</PrimaryButton>
                </div>

                <div v-if="cards.length === 0" class="bg-white dark:bg-gray-800 rounded-2xl p-8 text-center border border-gray-100 dark:border-gray-700 shadow-sm">
                    <div class="w-16 h-16 bg-gray-50 dark:bg-gray-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="pi pi-credit-card text-2xl text-gray-400"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-1">Nenhum cartão cadastrado</h3>
                    <p class="text-gray-500 text-sm">Adicione um cartão para começar a controlar suas faturas e compras parceladas.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div v-for="card in cards" :key="card.id" class="relative group rounded-2xl overflow-hidden shadow-md hover:shadow-lg transition-all duration-300">
                        <!-- Card Design Background -->
                        <div class="absolute inset-0 opacity-90" :style="{ backgroundColor: card.color }"></div>
                        
                        <!-- Shine Effect -->
                        <div class="absolute top-0 right-0 -mr-16 w-32 h-64 bg-white opacity-10 transform rotate-45 pointer-events-none"></div>

                        <!-- Card Content -->
                        <div class="relative p-6 text-white h-full flex flex-col justify-between min-h-[200px]">
                            
                            <!-- Header -->
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-bold text-lg tracking-wide uppercase shadow-sm">{{ card.name }}</h3>
                                </div>
                                <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button @click="openModal(card)" class="p-1.5 bg-white/20 hover:bg-white/40 rounded-lg backdrop-blur-sm transition">
                                        <i class="pi pi-pencil text-sm"></i>
                                    </button>
                                    <button @click="confirmDelete(card.id)" class="p-1.5 bg-white/20 hover:bg-red-500/80 rounded-lg backdrop-blur-sm transition">
                                        <i class="pi pi-trash text-sm"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mt-4 mb-2 opacity-70 flex justify-between items-center">
                                <i class="pi pi-wifi text-2xl transform rotate-90"></i>
                                <button @click="router.get(route('credit_cards.invoice', card.id))" class="text-xs bg-white/20 hover:bg-white/40 transition px-3 py-1.5 rounded-full font-medium backdrop-blur-sm">
                                    Ver Fatura
                                </button>
                            </div>

                            <!-- Limit Info -->
                            <div class="mt-auto">
                                <div class="flex justify-between text-sm mb-1 opacity-90">
                                    <span>Limite Utilizado</span>
                                    <span>{{ formatCurrency(card.used_limit) }} / {{ formatCurrency(card.limit) }}</span>
                                </div>
                                <div class="w-full bg-black/20 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full bg-white transition-all duration-500" 
                                         :style="{ width: `${Math.min(100, (card.used_limit / card.limit) * 100)}%` }">
                                    </div>
                                </div>
                                
                                <div class="flex justify-between mt-4 text-[11px] uppercase tracking-wider opacity-80 font-medium">
                                    <span>Vencimento: Dia {{ card.due_day }}</span>
                                    <span>Fechamento: Dia {{ card.closing_day }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Modal Form -->
        <Modal :show="isModalOpen" @close="isModalOpen = false" maxWidth="md">
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                    {{ editingCardId ? 'Editar Cartão' : 'Novo Cartão' }}
                </h2>
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <InputLabel for="name" value="Nome/Apelido do Cartão" />
                        <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.name" required placeholder="Ex: Nubank, Itaú" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>
                    
                    <div>
                        <InputLabel for="limit" value="Limite Total (R$)" />
                        <TextInput id="limit" type="number" step="0.01" min="0" class="mt-1 block w-full" v-model="form.limit" required />
                        <InputError class="mt-2" :message="form.errors.limit" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="closing_day" value="Dia de Fechamento" />
                            <TextInput id="closing_day" type="number" min="1" max="31" class="mt-1 block w-full" v-model="form.closing_day" required />
                        </div>
                        <div>
                            <InputLabel for="due_day" value="Dia de Vencimento" />
                            <TextInput id="due_day" type="number" min="1" max="31" class="mt-1 block w-full" v-model="form.due_day" required />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="color" value="Cor do Cartão" />
                        <input id="color" type="color" class="mt-1 block w-full h-10 p-1 rounded-md border border-gray-300 dark:border-gray-700" v-model="form.color" />
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="isModalOpen = false" class="mr-3 inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                            Cancelar
                        </button>
                        <PrimaryButton :disabled="form.processing">Salvar</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Delete Modal -->
        <Modal :show="confirmDeleteModalOpen" @close="confirmDeleteModalOpen = false" maxWidth="sm">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600">
                        <i class="pi pi-exclamation-triangle text-xl"></i>
                    </div>
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Remover Cartão
                    </h2>
                </div>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Tem certeza que deseja excluir este cartão? Isso não excluirá os lançamentos já feitos, mas eles perderão o vínculo com o cartão.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="confirmDeleteModalOpen = false" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                        Cancelar
                    </button>
                    <DangerButton @click="deleteCard">
                        Excluir
                    </DangerButton>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>