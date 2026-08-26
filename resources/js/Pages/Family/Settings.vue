<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    family: Object,
    invites: Array,
});

const page = usePage();
const currentUser = page.props.auth.user;

const currentTime = ref(new Date().getTime());
let timer = null;

onMounted(() => {
    timer = setInterval(() => {
        currentTime.value = new Date().getTime();
    }, 1000);
});

onUnmounted(() => {
    if (timer) clearInterval(timer);
});

const formatTimeLeft = (expiresAt) => {
    if (!expiresAt) return '';
    const expiry = new Date(expiresAt).getTime();
    const diff = expiry - currentTime.value;
    
    if (diff <= 0) return 'Expirado';
    
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);
    
    return `${hours}h ${minutes}m ${seconds}s`;
};

const createForm = useForm({
    name: '',
    slug: '',
});

const inviteForm = useForm({});

const formName = useForm({
    name: props.family?.name || '',
});

const generateInvite = () => {
    inviteForm.post(route('family.invite'), {
        preserveScroll: true,
    });
};

const updateName = () => {
    formName.put(route('family.update', props.family.id));
};

const confirmDeleteFamilyModalOpen = ref(false);
const deleteFamilyForm = useForm({
    confirm_name: ''
});

const confirmDeleteFamily = () => {
    confirmDeleteFamilyModalOpen.value = true;
};

const executeDeleteFamily = () => {
    deleteFamilyForm.delete(route('family.destroy', props.family.id), {
        onSuccess: () => {
            confirmDeleteFamilyModalOpen.value = false;
            deleteFamilyForm.reset();
        }
    });
};

const confirmMemberModalOpen = ref(false);
const memberToRemove = ref(null);

const confirmRemoveMember = (userId) => {
    memberToRemove.value = userId;
    confirmMemberModalOpen.value = true;
};

const executeRemoveMember = () => {
    if (memberToRemove.value) {
        inviteForm.delete(route('family.removeMember', memberToRemove.value), {
            onSuccess: () => {
                confirmMemberModalOpen.value = false;
                memberToRemove.value = null;
            }
        });
    }
};

const isCopied = ref(false);
const copyToClipboard = (token) => {
    navigator.clipboard.writeText(token);
    isCopied.value = true;
    setTimeout(() => {
        isCopied.value = false;
    }, 2000);
};
</script>

<template>
    <Head title="Configurações da Família" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Configurações da Família
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                
                <!-- Create Family -->
                <div v-if="!family" class="p-4 sm:p-8 bg-white shadow sm:rounded-lg dark:bg-gray-800">
                    <section class="max-w-xl">
                        <header>
                            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Criar Família</h2>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                Crie uma família para compartilhar a gestão financeira.
                            </p>
                        </header>

                        <form @submit.prevent="createForm.post(route('family.store'))" class="mt-6 space-y-6">
                            <div>
                                <InputLabel for="name" value="Nome da Família" />
                                <TextInput id="name" type="text" class="mt-1 block w-full" v-model="createForm.name" required autofocus />
                                <InputError class="mt-2" :message="createForm.errors.name" />
                            </div>

                            <div>
                                <InputLabel for="slug" value="Slug (Ex: familiabottoni)" />
                                <TextInput id="slug" type="text" class="mt-1 block w-full" v-model="createForm.slug" required />
                                <InputError class="mt-2" :message="createForm.errors.slug" />
                                <p class="mt-1 text-xs text-gray-500">Isso será usado no link de acesso: /{{ createForm.slug }}</p>
                            </div>

                            <div class="flex items-center gap-4">
                                <PrimaryButton :disabled="createForm.processing">Criar</PrimaryButton>
                            </div>
                        </form>
                    </section>
                </div>

                <div v-else>
                    <!-- Family Info -->
                    <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg dark:bg-gray-800 mb-6">
                        <section class="max-w-xl">
                            <header>
                                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Detalhes da Família</h2>
                            </header>
                            
                            <form @submit.prevent="updateName" class="mt-6 space-y-6">
                                <div>
                                    <InputLabel for="edit_name" value="Nome da Família" />
                                    <TextInput
                                        id="edit_name"
                                        type="text"
                                        class="mt-1 block w-full"
                                        v-model="formName.name"
                                        required
                                    />
                                    <InputError class="mt-2" :message="formName.errors.name" />
                                </div>
                                <div class="flex items-center gap-4">
                                    <PrimaryButton :disabled="formName.processing">Atualizar Nome</PrimaryButton>
                                    <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0" leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                                        <p v-if="formName.recentlySuccessful" class="text-sm text-gray-600 dark:text-gray-400">Salvo.</p>
                                    </Transition>
                                </div>
                            </form>
                        </section>
                    </div>

                    <!-- Invites -->
                    <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg dark:bg-gray-800 mb-6" v-if="family.created_by === currentUser.id">
                        <section>
                            <header class="flex justify-between items-center">
                                <div>
                                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Convites (Uso Único)</h2>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                        Gere códigos para adicionar membros à sua família.
                                    </p>
                                </div>
                                <PrimaryButton @click="generateInvite" :disabled="inviteForm.processing">
                                    Gerar Convite
                                </PrimaryButton>
                            </header>

                            <div class="mt-6">
                                <div v-if="invites.length === 0" class="text-sm text-gray-500 italic">
                                    Nenhum convite ativo.
                                </div>
                                <ul v-else class="space-y-3">
                                    <li v-for="invite in invites" :key="invite.id" class="flex flex-col sm:flex-row justify-between sm:items-center p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 gap-4">
                                        <div class="flex items-center gap-4">
                                            <code class="text-lg font-bold text-indigo-600 dark:text-indigo-400 select-all tracking-widest bg-white dark:bg-gray-800 px-3 py-1 rounded shadow-sm">{{ invite.token }}</code>
                                            <span class="text-xs font-medium px-2 py-1 rounded-full flex items-center" :class="formatTimeLeft(invite.expires_at) === 'Expirado' ? 'bg-rose-100 text-rose-700' : 'bg-orange-100 text-orange-700'">
                                                <i class="pi pi-clock mr-1 text-xs"></i> 
                                                {{ formatTimeLeft(invite.expires_at) }}
                                            </span>
                                        </div>
                                        <button @click="copyToClipboard(invite.token)" class="inline-flex items-center px-3 py-1.5 border border-gray-300 dark:border-gray-500 rounded-md text-xs font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors">
                                            <i class="pi pi-copy mr-2" v-if="!isCopied"></i>
                                            <i class="pi pi-check mr-2 text-emerald-500" v-else></i>
                                            {{ isCopied ? 'Copiado!' : 'Copiar Código' }}
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </section>
                    </div>

                    <!-- Members -->
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-2xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700">
                        <div class="p-6">
                            <div class="flex items-center gap-3 mb-6 border-b pb-4 border-gray-100 dark:border-gray-700">
                                <div class="p-2 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400">
                                    <i class="pi pi-users text-xl"></i>
                                </div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Membros da Família</h3>
                            </div>

                            <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                                <li v-for="member in family.members" :key="member.id" class="py-4 flex justify-between items-center group">
                                    <div class="flex items-center gap-4">
                                        <div class="h-10 w-10 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold text-lg shadow-sm">
                                            {{ member.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ member.name }} 
                                                <span v-if="member.id === currentUser.id" class="ml-2 text-xs font-medium bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full">Você</span>
                                                <span v-if="family.created_by === member.id" class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">Administrador</span>
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ member.email }}</p>
                                        </div>
                                    </div>
                                    <div v-if="(family.created_by === currentUser.id && member.id !== currentUser.id) || (currentUser.id === member.id && family.created_by !== currentUser.id)">
                                        <button v-if="member.id !== currentUser.id" @click="confirmRemoveMember(member.id)" class="opacity-0 group-hover:opacity-100 transition-opacity p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-900/20 rounded-full" title="Remover Membro">
                                            <i class="pi pi-user-minus"></i>
                                        </button>
                                        <button v-else @click="confirmRemoveMember(member.id)" class="text-sm font-medium text-rose-600 hover:text-rose-800 dark:text-rose-400 dark:hover:text-rose-300 px-3 py-1 rounded-md hover:bg-rose-50 dark:hover:bg-rose-900/20 transition">
                                            Sair da Família
                                        </button>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Delete Family -->
                    <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg dark:bg-gray-800 mt-6" v-if="family.created_by === currentUser.id">
                        <section class="max-w-xl">
                            <header>
                                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Excluir Família</h2>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                    Uma vez que a família for excluída, todos os recursos e dados (lançamentos, cartões, metas, etc.) associados a ela serão apagados permanentemente. Esta ação não pode ser desfeita.
                                </p>
                            </header>

                            <DangerButton @click="confirmDeleteFamily" class="mt-6">
                                Excluir Família
                            </DangerButton>
                        </section>
                    </div>
                </div>

            </div>
        </div>
        <Modal :show="confirmMemberModalOpen" @close="confirmMemberModalOpen = false" maxWidth="sm">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600">
                        <i class="pi pi-exclamation-triangle text-xl"></i>
                    </div>
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Remover Membro
                    </h2>
                </div>
                
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Tem certeza que deseja {{ memberToRemove === currentUser.id ? 'sair desta família' : 'remover este membro' }}?
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="confirmMemberModalOpen = false" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                        Cancelar
                    </button>
                    <DangerButton :disabled="inviteForm.processing" @click="executeRemoveMember">
                        Confirmar
                    </DangerButton>
                </div>
            </div>
        </Modal>

        <!-- Delete Family Modal -->
        <Modal :show="confirmDeleteFamilyModalOpen" @close="confirmDeleteFamilyModalOpen = false" maxWidth="md">
            <div class="p-6">
                <div class="flex items-center gap-4 mb-4">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-600">
                        <i class="pi pi-trash text-xl"></i>
                    </div>
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Excluir Família
                    </h2>
                </div>
                
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Tem certeza que deseja excluir esta família? Todos os dados vinculados a ela serão permanentemente removidos.
                </p>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400 font-bold">
                    Para confirmar, digite o nome da família (<span class="text-gray-900 dark:text-gray-100 select-all">{{ family?.name }}</span>):
                </p>

                <div class="mt-4">
                    <TextInput
                        type="text"
                        class="mt-1 block w-full"
                        v-model="deleteFamilyForm.confirm_name"
                        placeholder="Nome da Família"
                        @keyup.enter="executeDeleteFamily"
                    />
                    <InputError class="mt-2" :message="deleteFamilyForm.errors.confirm_name" />
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" @click="confirmDeleteFamilyModalOpen = false" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                        Cancelar
                    </button>
                    <DangerButton 
                        :disabled="deleteFamilyForm.processing || deleteFamilyForm.confirm_name !== family?.name" 
                        @click="executeDeleteFamily"
                    >
                        Excluir Permanentemente
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>