<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    families: Array,
});

const selectForm = useForm({
    type: '',
    family_id: null,
});

const selectProfile = (type, familyId = null) => {
    selectForm.type = type;
    selectForm.family_id = familyId;
    selectForm.post(route('profiles.select'));
};

const isCreateModalOpen = ref(false);
const isJoinModalOpen = ref(false);

const createForm = useForm({
    name: '',
});

const joinForm = useForm({
    invite_token: '',
});

const createFamily = () => {
    createForm.post(route('family.store'), {
        onSuccess: () => isCreateModalOpen.value = false,
    });
};

const joinFamily = () => {
    joinForm.post(route('family.join'), {
        onSuccess: () => isJoinModalOpen.value = false,
    });
};
</script>

<template>
    <Head title="Quem está acessando?" />

    <div class="min-h-screen bg-gray-900 text-white flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        
        <div class="absolute top-8 left-8">
            <ApplicationLogo class="w-12 h-12 shadow-lg rounded-2xl" />
        </div>
        
        <h1 class="text-4xl sm:text-5xl font-bold mb-12 text-center">Quem está acessando?</h1>

        <div class="flex flex-wrap justify-center gap-6 sm:gap-10 max-w-5xl">
            <!-- Personal Profile -->
            <button @click="selectProfile('personal')" class="group flex flex-col items-center gap-4 transition-transform transform hover:scale-105">
                <div class="w-32 h-32 sm:w-40 sm:h-40 bg-emerald-500 rounded-xl flex items-center justify-center border-4 border-transparent group-hover:border-white shadow-lg overflow-hidden relative">
                    <span class="text-5xl text-white font-bold">{{ $page.props.auth.user.name.charAt(0) }}</span>
                </div>
                <span class="text-xl text-gray-400 group-hover:text-white font-medium">Pessoal</span>
            </button>

            <!-- Family Profiles -->
            <button v-for="family in families" :key="family.id" @click="selectProfile('family', family.id)" class="group flex flex-col items-center gap-4 transition-transform transform hover:scale-105">
                <div class="w-32 h-32 sm:w-40 sm:h-40 bg-indigo-500 rounded-xl flex items-center justify-center border-4 border-transparent group-hover:border-white shadow-lg overflow-hidden relative">
                    <i class="pi pi-users text-5xl text-white"></i>
                </div>
                <span class="text-xl text-gray-400 group-hover:text-white font-medium text-center truncate w-32 sm:w-40">{{ family.name }}</span>
            </button>

            <!-- Join Family -->
            <button @click="isJoinModalOpen = true" class="group flex flex-col items-center gap-4 transition-transform transform hover:scale-105">
                <div class="w-32 h-32 sm:w-40 sm:h-40 bg-gray-800 rounded-xl flex items-center justify-center border-4 border-transparent group-hover:border-white shadow-lg overflow-hidden relative">
                    <i class="pi pi-sign-in text-5xl text-gray-400 group-hover:text-white"></i>
                </div>
                <span class="text-xl text-gray-400 group-hover:text-white font-medium">Entrar em Família</span>
            </button>

            <!-- Create Family -->
            <button @click="isCreateModalOpen = true" class="group flex flex-col items-center gap-4 transition-transform transform hover:scale-105">
                <div class="w-32 h-32 sm:w-40 sm:h-40 bg-gray-800 rounded-xl flex items-center justify-center border-4 border-transparent group-hover:border-white shadow-lg overflow-hidden relative">
                    <i class="pi pi-plus text-5xl text-gray-400 group-hover:text-white"></i>
                </div>
                <span class="text-xl text-gray-400 group-hover:text-white font-medium">Criar Família</span>
            </button>
        </div>

        <div class="mt-20">
            <Link :href="route('logout')" method="post" as="button" class="px-6 py-2 border border-gray-600 text-gray-400 hover:text-white hover:border-white uppercase tracking-widest font-semibold transition">
                Sair
            </Link>
        </div>

        <!-- Modals -->
        <Modal :show="isCreateModalOpen" @close="isCreateModalOpen = false">
            <div class="p-6 bg-white dark:bg-gray-800">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                    Criar Nova Família
                </h2>
                <form @submit.prevent="createFamily">
                    <div>
                        <InputLabel for="name" value="Nome da Família" />
                        <TextInput id="name" type="text" class="mt-1 block w-full" v-model="createForm.name" required autofocus />
                        <InputError class="mt-2" :message="createForm.errors.name" />
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="isCreateModalOpen = false" class="mr-3 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 font-medium">Cancelar</button>
                        <PrimaryButton :disabled="createForm.processing">Criar</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <Modal :show="isJoinModalOpen" @close="isJoinModalOpen = false">
            <div class="p-6 bg-white dark:bg-gray-800">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                    Entrar em uma Família
                </h2>
                <form @submit.prevent="joinFamily">
                    <div>
                        <InputLabel for="invite_token" value="Código de Convite" />
                        <TextInput id="invite_token" type="text" class="mt-1 block w-full" v-model="joinForm.invite_token" required placeholder="Cole o código aqui" />
                        <InputError class="mt-2" :message="joinForm.errors.invite_token" />
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="isJoinModalOpen = false" class="mr-3 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 font-medium">Cancelar</button>
                        <PrimaryButton :disabled="joinForm.processing">Entrar</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>
    </div>
</template>
