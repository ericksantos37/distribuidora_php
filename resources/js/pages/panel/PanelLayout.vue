<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuth } from '../../composables/useAuth';

const route = useRoute();
const { isAdmin } = useAuth();

const links = computed(() => [
    { name: 'panel-products', label: 'Produtos' },
    { name: 'panel-categories', label: 'Categorias' },
    { name: 'panel-orders', label: 'Pedidos' },
    ...(isAdmin.value ? [{ name: 'panel-users', label: 'Usuários' }] : []),
]);

// O formulário de produto também conta como a seção "Produtos".
const isCurrent = (name) => route.name === name || (name === 'panel-products' && String(route.name).startsWith('panel-product'));
</script>

<template>
    <div class="container-page grid gap-x-10 gap-y-6 py-6 lg:grid-cols-[13rem_minmax(0,1fr)] lg:py-10">
        <nav aria-label="Painel" class="min-w-0 lg:sticky lg:top-24 lg:self-start">
            <p class="hidden font-display text-3xl leading-none font-bold lg:block">Painel</p>
            <ul class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1 sm:-mx-6 sm:px-6 lg:mx-0 lg:mt-4 lg:flex-col lg:gap-1 lg:overflow-visible lg:p-0">
                <li v-for="link in links" :key="link.name" class="shrink-0">
                    <RouterLink
                        :to="{ name: link.name }"
                        :aria-current="isCurrent(link.name) ? 'page' : undefined"
                        class="flex min-h-11 items-center rounded-md border px-4 font-medium lg:border-transparent"
                        :class="isCurrent(link.name) ? 'border-brand bg-brand text-white' : 'border-line hover:bg-surface'"
                    >
                        {{ link.label }}
                    </RouterLink>
                </li>
            </ul>
        </nav>
        <div class="min-w-0">
            <RouterView />
        </div>
    </div>
</template>
