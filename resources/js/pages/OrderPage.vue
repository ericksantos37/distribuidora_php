<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import DeliveryAddress from '../components/DeliveryAddress.vue';
import OrderStatus from '../components/OrderStatus.vue';
import { useAsync } from '../composables/useAsync';
import { cancelOrder, fetchOrder } from '../services/api';
import { formatDateTime } from '../utils/date';
import { formatPrice } from '../utils/price';
import { openOrderReceipt } from '../utils/receipt';
import { setPageTitle } from '../utils/title';

const props = defineProps({
    id: { type: String, required: true },
});

const route = useRoute();
const { data: order, error, load } = useAsync(() => fetchOrder(props.id), null);
const notFound = computed(() => error.value?.status === 404);
const confirming = ref(false);
const cancelling = ref(false);
const actionError = ref('');

watch(
    () => props.id,
    () => {
        order.value = null;
        load();
    },
);
watch(order, (value) => value && setPageTitle(`Pedido nº ${value.number}`));

async function openReceipt() {
    actionError.value = '';

    try {
        await openOrderReceipt(props.id);
    } catch (reason) {
        console.error(reason);
        actionError.value = 'Não foi possível abrir o comprovante. Tente de novo.';
    }
}

async function confirmCancel() {
    actionError.value = '';
    cancelling.value = true;

    try {
        order.value = await cancelOrder(props.id);
    } catch (reason) {
        console.error(reason);
        actionError.value =
            reason.status === 409
                ? 'Este pedido já saiu para entrega ou foi encerrado e não pode mais ser cancelado.'
                : 'Não foi possível cancelar o pedido. Tente de novo.';

        if (reason.status === 409) {
            load();
        }
    } finally {
        cancelling.value = false;
        confirming.value = false;
    }
}
</script>

<template>
    <div class="container-page max-w-4xl py-8 lg:py-10">
        <RouterLink :to="{ name: 'orders' }" class="inline-flex min-h-11 items-center text-brand underline-offset-4 hover:underline">Meus pedidos</RouterLink>

        <div v-if="notFound" class="py-6">
            <h1 class="text-5xl">Pedido não encontrado</h1>
        </div>
        <div v-else-if="error && !order" role="alert" class="mt-4">
            <p>Não foi possível carregar o pedido.</p>
            <button type="button" class="mt-3 min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface" @click="load">Tentar de novo</button>
        </div>
        <p v-else-if="!order" class="mt-4 text-muted">Carregando o pedido…</p>

        <template v-else>
            <p v-if="route.query.novo && order.status === 'pending'" role="status" class="mt-2 mb-6 rounded-md bg-brand px-4 py-3 text-lg font-medium text-white">
                Pedido feito! Você pode acompanhar a entrega por aqui.
            </p>

            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                <h1 class="text-4xl sm:text-5xl">Pedido nº {{ order.number }}</h1>
                <OrderStatus :order="order" class="text-lg" />
            </div>
            <p class="mt-2 text-muted">Feito em {{ formatDateTime(order.created_at) }}</p>

            <table class="mt-8 w-full border-t border-line [&_td]:border-b [&_td]:border-line [&_td]:py-3 [&_td]:align-top">
                <caption class="sr-only">Produtos do pedido</caption>
                <thead class="sr-only">
                    <tr><th scope="col">Produto</th><th scope="col">Subtotal</th></tr>
                </thead>
                <tbody>
                    <tr v-for="(item, index) in order.items" :key="index">
                        <td class="pr-4">
                            <span class="font-medium wrap-anywhere">{{ item.product_name }}</span>
                            <span class="block text-muted tabular-nums">{{ item.quantity }} x {{ formatPrice(item.unit_price) }}</span>
                        </td>
                        <td class="text-right font-medium whitespace-nowrap tabular-nums">{{ formatPrice(item.subtotal) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="font-bold">
                        <th scope="row" class="py-4 text-left text-xl">Total</th>
                        <td class="border-0! py-4 text-right text-2xl whitespace-nowrap tabular-nums">{{ formatPrice(order.total) }}</td>
                    </tr>
                </tfoot>
            </table>

            <div class="mt-6 grid gap-8 sm:grid-cols-2">
                <section>
                    <h2 class="text-2xl">Entrega</h2>
                    <DeliveryAddress class="mt-2" :name="order.customer_name" :phone="order.phone" :address="order.address" />
                </section>
                <section>
                    <h2 class="text-2xl">Pagamento</h2>
                    <p class="mt-2">{{ order.payment_method_label ?? 'Não informado' }}</p>
                </section>
            </div>

            <p v-if="actionError" role="alert" class="mt-8 font-medium text-danger">{{ actionError }}</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <button type="button" class="min-h-12 rounded-md bg-brand px-6 font-semibold text-white hover:bg-brand-dark" @click="openReceipt">
                    Imprimir comprovante
                </button>
                <template v-if="order.status === 'pending'">
                    <button
                        v-if="!confirming"
                        type="button"
                        class="min-h-12 rounded-md border border-ink px-6 font-semibold hover:bg-surface"
                        @click="confirming = true"
                    >
                        Cancelar pedido
                    </button>
                    <div v-else role="group" aria-label="Confirmar cancelamento" class="flex flex-wrap items-center gap-3">
                        <span class="font-medium">Cancelar este pedido?</span>
                        <button
                            type="button"
                            class="min-h-12 rounded-md bg-danger px-6 font-semibold text-white disabled:opacity-60"
                            :disabled="cancelling"
                            @click="confirmCancel"
                        >
                            {{ cancelling ? 'Cancelando…' : 'Sim, cancelar' }}
                        </button>
                        <button type="button" class="min-h-12 rounded-md border border-ink px-6 font-semibold hover:bg-surface" @click="confirming = false">Não</button>
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>
