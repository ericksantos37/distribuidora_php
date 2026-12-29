<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuth } from '../composables/useAuth';
import { returnPath } from '../utils/redirect';

const route = useRoute();
const { user, isAdmin } = useAuth();

// Se o login foi pedido por uma página específica, a opção correspondente volta para ela.
const requested = computed(() => {
    const path = returnPath(route);

    return typeof path === 'string' ? path : null;
});
const wantsPanel = computed(() => requested.value?.startsWith('/painel'));

const options = computed(() => [
    {
        title: 'Painel de controle',
        text: `Produtos, categorias${isAdmin.value ? ', pedidos e usuários' : ' e pedidos'} da distribuidora.`,
        to: wantsPanel.value ? requested.value : { name: 'panel-products' },
        style: 'bg-brand text-white hover:bg-brand-dark',
    },
    {
        title: 'Loja',
        text: 'O site como os clientes veem, para navegar e comprar.',
        to: requested.value && !wantsPanel.value ? requested.value : { name: 'home' },
        style: 'bg-sun text-ink hover:brightness-95',
    },
]);
</script>

<template>
    <div class="container-page max-w-4xl py-12">
        <p class="text-lg text-muted">Olá, {{ user?.name }}</p>
        <h1 class="mt-1 text-5xl">Para onde você quer ir?</h1>
        <div class="mt-8 grid gap-5 sm:grid-cols-2">
            <RouterLink v-for="option in options" :key="option.title" :to="option.to" class="flex min-h-52 flex-col justify-end rounded-lg p-6" :class="option.style">
                <span class="font-display text-4xl leading-none font-bold">{{ option.title }}</span>
                <span class="mt-3 text-lg">{{ option.text }}</span>
            </RouterLink>
        </div>
    </div>
</template>
