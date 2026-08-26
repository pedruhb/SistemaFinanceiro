<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});
</script>

<template>
    <Head>
        <title>Bem-vindo ao Sistema Financeiro Familiar</title>
        <meta name="description" content="O Sistema Financeiro ajuda você a registrar gastos, acompanhar receitas e ter uma visão clara da saúde financeira da sua casa. Simples, rápido e colaborativo." />
        <meta property="og:title" content="Sistema Financeiro Familiar - Controle de Gastos" />
        <meta property="og:description" content="Controle as finanças da sua família em um só lugar. Registre lançamentos e acompanhe a evolução financeira." />
        <meta property="og:image" content="/favicon.ico" />
        <meta name="twitter:card" content="summary_large_image" />
    </Head>

    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 selection:bg-emerald-500 selection:text-white">
        <!-- Navigation -->
        <nav class="absolute top-0 w-full p-6 z-10 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <ApplicationLogo class="w-10 h-10 shadow-lg rounded-2xl" />
                <span class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Sistema<span class="text-emerald-500">Financeiro</span></span>
            </div>

            <div v-if="canLogin" class="flex gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white transition"
                >
                    Dashboard
                </Link>

                <template v-else>
                    <Link
                        :href="route('login')"
                        class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white transition py-2"
                    >
                        Entrar
                    </Link>

                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-full font-semibold shadow-md transition-all transform hover:scale-105"
                    >
                        Criar Conta Grátis
                    </Link>
                </template>
            </div>
        </nav>

        <!-- Hero Section -->
        <div class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 overflow-hidden">
            <div class="absolute inset-0 bg-[url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%2310b981\' fill-opacity=\'0.05\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')] opacity-50 dark:opacity-20"></div>
            
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h1 class="text-5xl md:text-6xl lg:text-7xl font-extrabold text-gray-900 dark:text-white tracking-tight mb-8">
                    Controle as finanças da sua <br class="hidden md:block" />
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-teal-600">família em um só lugar</span>
                </h1>
                
                <p class="mt-4 max-w-2xl mx-auto text-xl text-gray-500 dark:text-gray-400 mb-10">
                    O Sistema Financeiro ajuda você a registrar gastos, acompanhar receitas e ter uma visão clara da saúde financeira da sua casa. Simples, rápido e colaborativo.
                </p>
                
                <div class="flex justify-center gap-4 flex-col sm:flex-row">
                    <Link :href="route('register')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-8 py-4 rounded-full font-bold text-lg shadow-lg shadow-emerald-500/30 transition-all transform hover:-translate-y-1">
                        Começar Agora
                    </Link>
                    <a href="#como-funciona" class="bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 px-8 py-4 rounded-full font-bold text-lg shadow-sm transition-all">
                        Como Funciona
                    </a>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="py-20 bg-white dark:bg-gray-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white">Tudo que você precisa para organizar sua vida financeira</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
                    <!-- Feature 1 -->
                    <div class="p-8 bg-gray-50 dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 hover:shadow-xl transition-shadow">
                        <div class="w-14 h-14 bg-emerald-100 dark:bg-emerald-900/50 rounded-xl flex items-center justify-center mb-6">
                            <i class="pi pi-users text-2xl text-emerald-600 dark:text-emerald-400"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Gestão Familiar</h3>
                        <p class="text-gray-600 dark:text-gray-400">Crie uma família, gere links de convite e adicione membros para que todos colaborem com o orçamento da casa.</p>
                    </div>

                    <!-- Feature 2 -->
                    <div class="p-8 bg-gray-50 dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 hover:shadow-xl transition-shadow">
                        <div class="w-14 h-14 bg-indigo-100 dark:bg-indigo-900/50 rounded-xl flex items-center justify-center mb-6">
                            <i class="pi pi-chart-pie text-2xl text-indigo-600 dark:text-indigo-400"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Dashboard Completo</h3>
                        <p class="text-gray-600 dark:text-gray-400">Visualize seus gastos e receitas através de gráficos interativos. Veja seu saldo pessoal e o consolidado da família.</p>
                    </div>

                    <!-- Feature 3 -->
                    <div class="p-8 bg-gray-50 dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 hover:shadow-xl transition-shadow">
                        <div class="w-14 h-14 bg-rose-100 dark:bg-rose-900/50 rounded-xl flex items-center justify-center mb-6">
                            <i class="pi pi-tags text-2xl text-rose-600 dark:text-rose-400"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-3">Categorização Automática</h3>
                        <p class="text-gray-600 dark:text-gray-400">Adicione um lançamento e o sistema automaticamente sugere categorias como Alimentação, Transporte e Contas Básicas.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- How it works -->
        <div id="como-funciona" class="py-20 bg-gray-50 dark:bg-gray-900">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white">Como Funciona?</h2>
                </div>

                <div class="flex flex-col md:flex-row justify-center items-center gap-8 md:gap-12 relative">
                    <!-- Step 1 -->
                    <div class="flex flex-col items-center text-center max-w-xs z-10">
                        <div class="w-16 h-16 bg-white dark:bg-gray-800 rounded-full flex items-center justify-center text-2xl font-bold text-emerald-500 shadow-md border-2 border-emerald-100 dark:border-emerald-900 mb-4">1</div>
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Crie sua Conta</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Cadastre-se gratuitamente de forma rápida e segura.</p>
                    </div>

                    <!-- Line connector (desktop only) -->
                    <div class="hidden md:block absolute top-8 left-1/2 -translate-x-1/2 w-2/3 h-0.5 bg-gray-200 dark:bg-gray-700 -z-0"></div>

                    <!-- Step 2 -->
                    <div class="flex flex-col items-center text-center max-w-xs z-10">
                        <div class="w-16 h-16 bg-white dark:bg-gray-800 rounded-full flex items-center justify-center text-2xl font-bold text-emerald-500 shadow-md border-2 border-emerald-100 dark:border-emerald-900 mb-4">2</div>
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Configure a Família</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Crie um grupo familiar e convide membros com links exclusivos.</p>
                    </div>

                    <!-- Step 3 -->
                    <div class="flex flex-col items-center text-center max-w-xs z-10">
                        <div class="w-16 h-16 bg-emerald-500 rounded-full flex items-center justify-center text-2xl font-bold text-white shadow-md border-2 border-emerald-400 mb-4">3</div>
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Controle Total</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Registre lançamentos e acompanhe a evolução financeira.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-white dark:bg-gray-950 py-12 border-t border-gray-200 dark:border-gray-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row justify-between items-center gap-6">
                <div class="flex items-center gap-3">
                    <ApplicationLogo class="w-8 h-8 rounded-xl" />
                    <span class="font-bold text-gray-900 dark:text-white">Sistema Financeiro</span>
                </div>
                
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    &copy; {{ new Date().getFullYear() }} Sistema Financeiro Familiar. Todos os direitos reservados.
                </p>
                
                <div class="flex gap-4">
                    <a href="#" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300">
                        <span class="sr-only">GitHub</span>
                        <i class="pi pi-github text-xl"></i>
                    </a>
                </div>
            </div>
        </footer>
    </div>
</template>