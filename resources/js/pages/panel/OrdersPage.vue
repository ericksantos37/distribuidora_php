<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import DeliveryAddress from '../../components/DeliveryAddress.vue';
import OrderStatus from '../../components/OrderStatus.vue';
import PaginationNav from '../../components/PaginationNav.vue';
import ConfirmButton from '../../components/panel/ConfirmButton.vue';
import LoadState from '../../components/panel/LoadState.vue';
import { useAsync } from '../../composables/useAsync';
import { fetchOrders, updateOrderStatus } from '../../services/adminApi';
import { formatDateTime } from '../../utils/date';
import { actionMessage } from '../../utils/errors';
import { formatPrice } from '../../utils/price';
import { openOrderReceipt } from '../../utils/receipt';

const FILTERS = [
    { value: '', label: 'Todos' },
    { value: 'pending', label: 'Pendentes' },
    { value: 'delivering', label: 'Em entrega' },
    { value: 'delivered', label: 'Entregues' },
    { value: 'cancelled', label: 'Cancelados' },
];
// Próximo passo de cada pedido; mesmas regras de app/Enums/OrderStatus.php
const NEXT = {
    pending: { status: 'delivering', label: 'Saiu para entrega' },
    delivering: { status: 'delivered', label: 'Marcar como entregue' },
};

const route = useRoute();
const router = useRouter();
const status = computed(() => (FILTERS.some(({ value }) => value === route.query.status) ? route.query.status : ''));
const page = computed(() => Math.max(Number.parseInt(route.query.pagina, 10) || 1, 1));
const { data: result, loading, error, load } = useAsync(() => fetchOrders({ status: status.value, page: page.value }), null);
const busyId = ref(null);
const failure = ref({ id: null, text: '' });

watch([status, page], () => {
    if (route.name === 'panel-orders') {
        load();
    }
});

const goToPage = (number) => router.push({ query: { ...route.query, pagina: number > 1 ? number : undefined } });

async function run(order, action) {
    busyId.value = order.id;
    failure.value = { id: null, text: '' };

    try {
        await action();
    } catch (reason) {
        console.error(reason);
        failure.value = { id: order.id, text: actionMessage(reason, 'Este pedido já tinha mudado de status. A lista foi atualizada.') };
    } finally {
        busyId.value = null;
    }
}

const changeStatus = (order, next) =>
    run(order, async () => {
        try {
            await updateOrderStatus(order.id, next);
        } finally {
            await load();
        }
    });
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-4xl">Pedidos</h1>
        <button type="button" class="min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface" @click="load">Atualizar lista</button>
    </div>

    <nav aria-label="Filtrar por status" class="mt-5 flex flex-wrap gap-2">
        <RouterLink
            v-for="filter in FILTERS"
            :key="filter.value"
            :to="{ name: 'panel-orders', query: filter.value ? { status: filter.value } : {} }"
            :aria-current="filter.value === status ? 'true' : undefined"
            class="flex min-h-11 items-center rounded-md border px-4 font-medium"
            :class="filter.value === status ? 'border-brand bg-brand text-white' : 'border-line hover:bg-surface'"
        >
            {{ filter.label }}
        </RouterLink>
    </nav>

    <LoadState :ready="result !== null" :error="error" @retry="load">
        <p v-if="!result.data.length" class="mt-6">Nenhum pedido {{ status ? 'com este status' : 'recebido ainda' }}.</p>
        <ul class="mt-6 grid gap-5" :class="{ 'opacity-50': loading }">
            <li v-for="order in result.data" :key="order.id" class="rounded-lg border border-line p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                    <div>
                        <h2 class="text-2xl">Pedido nº {{ order.number }}</h2>
                        <p class="mt-1 text-muted">{{ formatDateTime(order.created_at) }}</p>
                    </div>
                    <OrderStatus :order="order" />
                </div>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div class="min-w-0">
                        <h3 class="font-semibold">Produtos</h3>
                        <ul>
                            <li v-for="(item, index) in order.items" :key="index" class="wrap-anywhere">{{ item.quantity }} x {{ item.product_name }}</li>
                        </ul>
                        <p class="mt-3"><strong class="text-xl tabular-nums">{{ formatPrice(order.total) }}</strong> em {{ order.payment_method_label ?? 'pagamento não informado' }}</p>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-semibold">Entrega</h3>
                        <DeliveryAddress :name="order.customer_name" :phone="order.phone" :address="order.address" />
                    </div>
                </div>
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button
                        v-if="NEXT[order.status]"
                        type="button"
                        class="min-h-11 rounded-md bg-brand px-4 font-semibold text-white hover:bg-brand-dark disabled:opacity-60"
                        :disabled="busyId === order.id"
                        @click="changeStatus(order, NEXT[order.status].status)"
                    >
                        {{ NEXT[order.status].label }}
                    </button>
                    <button type="button" class="min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface" @click="run(order, () => openOrderReceipt(order.id))">
                        Imprimir comprovante
                    </button>
                    <ConfirmButton
                        v-if="NEXT[order.status]"
                        :key="order.status"
                        label="Cancelar pedido"
                        question="Cancelar e devolver ao estoque?"
                        :busy="busyId === order.id"
                        @confirm="changeStatus(order, 'cancelled')"
                    />
                </div>
                <p v-if="failure.id === order.id" role="alert" class="mt-3 font-medium text-danger">{{ failure.text }}</p>
            </li>
        </ul>
        <PaginationNav :page="page" :last-page="result.meta.last_page" @change="goToPage" />
    </LoadState>
</template>
