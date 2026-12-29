<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuth } from '../composables/useAuth';
import { useCart } from '../composables/useCart';
import { company } from '../config/company';

const links = [
    { to: { name: 'home' }, label: 'Home' },
    { to: { name: 'catalog' }, label: 'Catálogo' },
    { to: { name: 'orders' }, label: 'Pedidos' },
];

const route = useRoute();
const router = useRouter();
const { count } = useCart();
const { isLoggedIn, isStaff, signOut } = useAuth();
const menuOpen = ref(false);
// Entre login e cadastro, mantém a página para onde a pessoa deve voltar.
const returnQuery = computed(() => (route.query.voltar ? { voltar: route.query.voltar } : {}));

watch(
    () => route.fullPath,
    () => (menuOpen.value = false),
);

async function leave() {
    // Sai da página protegida antes de encerrar a sessão, para não cair na tela de login.
    await router.push({ name: 'home' });
    menuOpen.value = false;
    await signOut();
}
</script>

<template>
    <header class="sticky top-0 z-20 bg-brand text-white" @keydown.esc="menuOpen = false">
        <div class="container-page flex min-h-16 items-center gap-x-8">
            <RouterLink :to="{ name: 'home' }" class="font-display text-3xl font-bold focus-visible:outline-white">
                {{ company.name }}
            </RouterLink>

            <nav
                id="main-menu"
                aria-label="Principal"
                class="absolute inset-x-0 top-full flex-col bg-brand-dark px-4 py-2 md:static md:flex md:flex-1 md:flex-row md:items-center md:gap-1 md:bg-transparent md:p-0"
                :class="menuOpen ? 'flex' : 'hidden'"
            >
                <RouterLink
                    v-for="link in links"
                    :key="link.label"
                    :to="link.to"
                    class="flex min-h-11 items-center px-3 font-medium underline-offset-8 hover:underline focus-visible:outline-white"
                    exact-active-class="underline decoration-sun decoration-3"
                >
                    {{ link.label }}
                </RouterLink>
                <template v-if="isLoggedIn">
                    <RouterLink
                        v-if="isStaff"
                        :to="{ name: 'panel-products' }"
                        class="my-1 flex min-h-11 items-center rounded-md bg-sun px-4 font-semibold text-ink hover:bg-white focus-visible:outline-white md:ml-auto"
                    >
                        Painel
                    </RouterLink>
                    <RouterLink
                        :to="{ name: 'account' }"
                        class="flex min-h-11 items-center px-3 font-medium underline-offset-8 hover:underline focus-visible:outline-white"
                        :class="{ 'md:ml-auto': !isStaff }"
                        exact-active-class="underline decoration-sun decoration-3"
                    >
                        Minha conta
                    </RouterLink>
                    <button
                        type="button"
                        class="flex min-h-11 items-center px-3 font-medium underline-offset-8 hover:underline focus-visible:outline-white"
                        @click="leave"
                    >
                        Sair
                    </button>
                </template>
                <template v-else>
                    <RouterLink
                        :to="{ name: 'login', query: returnQuery }"
                        class="flex min-h-11 items-center px-3 font-medium underline-offset-8 hover:underline focus-visible:outline-white md:ml-auto"
                        exact-active-class="underline decoration-sun decoration-3"
                    >
                        Entrar
                    </RouterLink>
                    <RouterLink
                        :to="{ name: 'register', query: returnQuery }"
                        class="my-1 flex min-h-11 items-center rounded-md px-3 font-semibold hover:bg-white hover:text-brand focus-visible:outline-white md:border md:border-white md:px-4"
                    >
                        Criar conta
                    </RouterLink>
                </template>
            </nav>

            <RouterLink
                :to="{ name: 'cart' }"
                class="ml-auto flex min-h-11 items-center gap-2 font-medium focus-visible:outline-white md:ml-0"
            >
                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 4h2.5l2.2 11h10.6L20.5 7.5H6.2" />
                    <circle cx="9" cy="19.5" r="1.3" />
                    <circle cx="17" cy="19.5" r="1.3" />
                </svg>
                <span class="sr-only sm:not-sr-only">Carrinho</span>
                <span class="min-w-6 rounded-full bg-sun px-1.5 text-center text-sm leading-6 font-bold text-ink tabular-nums">
                    {{ count }}<span class="sr-only"> {{ count === 1 ? 'item' : 'itens' }}</span>
                </span>
            </RouterLink>

            <button
                type="button"
                class="-mr-2 grid size-11 place-items-center focus-visible:outline-white md:hidden"
                aria-controls="main-menu"
                :aria-expanded="menuOpen"
                :aria-label="menuOpen ? 'Fechar menu' : 'Abrir menu'"
                @click="menuOpen = !menuOpen"
            >
                <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path :d="menuOpen ? 'M6 6l12 12M18 6L6 18' : 'M4 7h16M4 12h16M4 17h16'" />
                </svg>
            </button>
        </div>
    </header>
</template>
