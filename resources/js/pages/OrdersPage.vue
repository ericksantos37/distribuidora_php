<script setup>
import { computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import PaginationNav from '../components/PaginationNav.vue';
import OrderStatus from '../components/OrderStatus.vue';
import { useAsync } from '../composables/useAsync';
import { fetchOrders } from '../services/api';
import { formatDateTime } from '../utils/date';
import { formatPrice } from '../utils/price';

const route = useRoute();
const router = useRouter();
const page = computed(() => Math.max(Number.parseInt(route.query.pagina, 10) || 1, 1));
const { data: result, error, load } = useAsync(() => fetchOrders(page.value), null);

watch(page, () => {
    if (route.name === 'orders') {
        load();
    }
});

const countItems = (order) => order.items.reduce((total, { quantity }) => total + quantity, 0);
const changePage = (number) => router.push({ name: 'orders', query: { pagina: number > 1 ? number : undefined } });
</script>

<template>
    <div class="container-page max-w-4xl py-8 lg:py-10">
        <h1 class="text-5xl">Meus pedidos</h1>

        <div v-if="error" role="alert" class="mt-6">
            <p>Não foi possível carregar seus pedidos.</p>
            <button type="button" class="mt-3 min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface" @click="load">Tentar de novo</button>
        </div>
        <p v-else-if="!result" class="mt-6 text-muted">Carregando seus pedidos…</p>
        <div v-else-if="!result.data.length" class="mt-6">
            <p class="text-lg">Você ainda não fez nenhum pedido.</p>
            <RouterLink :to="{ name: 'catalog' }" class="mt-5 inline-flex min-h-12 items-center rounded-md bg-brand px-6 font-semibold text-white hover:bg-brand-dark">
                Ver catálogo
            </RouterLink>
        </div>
        <template v-else>
            <ul class="mt-6 border-t border-line">
                <li v-for="order in result.data" :key="order.id" class="border-b border-line">
                    <RouterLink
                        :to="{ name: 'order', params: { id: order.id } }"
                        class="grid grid-cols-[1fr_auto] items-center gap-x-6 gap-y-1 px-2 py-4 hover:bg-surface sm:grid-cols-[1fr_9rem_8rem]"
                    >
                        <span>
                            <span class="block text-lg font-semibold">Pedido nº {{ order.number }}</span>
                            <span class="block text-muted">
                                {{ formatDateTime(order.created_at) }}, {{ countItems(order) }} {{ countItems(order) === 1 ? 'item' : 'itens' }}
                            </span>
                        </span>
                        <span><OrderStatus :order="order" /></span>
                        <strong class="text-xl tabular-nums sm:text-right">{{ formatPrice(order.total) }}</strong>
                    </RouterLink>
                </li>
            </ul>
            <PaginationNav :page="page" :last-page="result.meta.last_page" @change="changePage" />
        </template>
    </div>
</template>
