<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import CartItem from '../components/CartItem.vue';
import DeliveryAddress from '../components/DeliveryAddress.vue';
import LoadError from '../components/LoadError.vue';
import ProfileForm from '../components/ProfileForm.vue';
import SubmitButton from '../components/SubmitButton.vue';
import { useAsync } from '../composables/useAsync';
import { useAuth } from '../composables/useAuth';
import { useCart } from '../composables/useCart';
import { useForm } from '../composables/useForm';
import { paymentMethods } from '../config/payments';
import { createOrder, fetchProductsByIds } from '../services/api';
import { currentPrice, formatPrice } from '../utils/price';

const router = useRouter();
const { items, count, setQuantity, remove, clear } = useCart();
const { user, isLoggedIn, loadUser } = useAuth();

const { data: products, error: productsError, load: loadProducts } = useAsync(
    () => (items.value.length ? fetchProductsByIds(items.value.map(({ id }) => id)) : []),
    null,
);
// Os dados da conta são recarregados para refletir mudanças feitas em outra aba.
const { error: userError, load: reloadUser } = useAsync(async () => (isLoggedIn.value ? loadUser() : null), null);

const { values, errors, message, submitting, submit } = useForm(
    { payment_method: '' },
    'Não conseguimos confirmar o pedido. Antes de tentar de novo, veja em Pedidos se ele foi criado.',
);
const editingAddress = ref(false);
const submittedIds = ref([]);

const lines = computed(() =>
    items.value.map((item) => {
        const product = products.value?.find(({ id }) => id === item.id) ?? null;
        const index = submittedIds.value.indexOf(item.id);
        let error = errors.value[`items.${index}.quantity`] ?? errors.value[`items.${index}.product_id`] ?? '';

        if (!product) {
            error = 'Este produto não está mais disponível. Remova para continuar.';
        } else if (!product.in_stock) {
            error = 'Produto esgotado. Remova para continuar.';
        }

        return { item, product, error };
    }),
);
const unavailable = computed(() => lines.value.some(({ product }) => !product?.in_stock));
const total = computed(() =>
    lines.value.reduce(
        (sum, { item, product }) => sum + (product?.in_stock ? Math.round(Number(currentPrice(product)) * 100) * item.quantity : 0),
        0,
    ) / 100,
);
const needsAddress = computed(() => user.value?.missing_delivery_fields.length > 0);
const otherError = computed(() => {
    const [field, text] = Object.entries(errors.value).find(([key]) => key !== 'payment_method') ?? [];

    return field?.startsWith('items.') ? 'Corrija os produtos marcados para finalizar.' : text;
});

const placeOrder = () =>
    submit(async ({ payment_method }) => {
        const orderItems = items.value.map(({ id, quantity }) => ({ product_id: id, quantity }));
        submittedIds.value = orderItems.map(({ product_id }) => product_id);

        try {
            const order = await createOrder({ payment_method, items: orderItems });
            clear();
            await router.push({ name: 'order', params: { id: order.id }, query: { novo: 1 } });
        } catch (error) {
            // Algo mudou desde que a tela abriu: atualiza estoque e dados de entrega.
            if (error.status === 422) {
                loadProducts();
                reloadUser();
            }

            throw error;
        }
    });

function updateQuantity(id, quantity) {
    errors.value = {};
    setQuantity(id, quantity);
}

function removeItem(id) {
    errors.value = {};
    remove(id);
}
</script>

<template>
    <div class="container-page py-8 lg:py-10">
        <h1 class="text-5xl">Carrinho</h1>

        <div v-if="!items.length" class="mt-6">
            <p class="text-lg">Seu carrinho está vazio.</p>
            <RouterLink :to="{ name: 'catalog' }" class="mt-5 inline-flex min-h-12 items-center rounded-md bg-brand px-6 font-semibold text-white hover:bg-brand-dark">
                Ver catálogo
            </RouterLink>
        </div>
        <LoadError v-else-if="productsError" @retry="loadProducts" />
        <p v-else-if="!products" class="mt-6 text-muted">Carregando o carrinho…</p>

        <div v-else class="mt-6 grid gap-x-12 gap-y-10 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <section aria-labelledby="cart-items" class="min-w-0">
                <h2 id="cart-items" class="text-3xl">Produtos</h2>
                <ul class="mt-2 border-t border-line">
                    <CartItem
                        v-for="{ item, product, error } in lines"
                        :key="item.id"
                        :item="item"
                        :product="product"
                        :error="error"
                        @quantity="updateQuantity(item.id, $event)"
                        @remove="removeItem(item.id)"
                    />
                </ul>
                <RouterLink :to="{ name: 'catalog' }" class="mt-3 inline-flex min-h-11 items-center font-semibold text-brand underline-offset-4 hover:underline">
                    Continuar comprando
                </RouterLink>
            </section>

            <section aria-labelledby="checkout" class="min-w-0 self-start rounded-lg bg-surface p-5 sm:p-6">
                <h2 id="checkout" class="text-3xl">Finalizar pedido</h2>
                <p class="mt-4 flex items-baseline justify-between gap-4">
                    <span>Total ({{ count }} {{ count === 1 ? 'item' : 'itens' }})</span>
                    <strong class="text-3xl tabular-nums" aria-live="polite">{{ formatPrice(total) }}</strong>
                </p>

                <template v-if="!isLoggedIn">
                    <p class="mt-5">Entre na sua conta para finalizar. Os produtos continuam no carrinho.</p>
                    <RouterLink
                        :to="{ name: 'login', query: { voltar: '/carrinho' } }"
                        class="mt-4 flex min-h-12 items-center justify-center rounded-md bg-brand px-6 font-semibold text-white hover:bg-brand-dark"
                    >
                        Entrar para finalizar
                    </RouterLink>
                    <RouterLink
                        :to="{ name: 'register', query: { voltar: '/carrinho' } }"
                        class="mt-2 flex min-h-11 items-center justify-center font-semibold text-brand underline-offset-4 hover:underline"
                    >
                        Criar conta
                    </RouterLink>
                </template>

                <div v-else-if="!user" class="mt-5">
                    <template v-if="userError">
                        <p role="alert">Não foi possível carregar seus dados.</p>
                        <button type="button" class="mt-3 min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-white" @click="reloadUser">Tentar de novo</button>
                    </template>
                    <p v-else class="text-muted">Carregando seus dados…</p>
                </div>

                <template v-else>
                    <h3 class="mt-6 font-semibold">Entrega</h3>
                    <template v-if="needsAddress || editingAddress">
                        <p class="mt-1 mb-4">Informe o telefone e o endereço para a entrega.</p>
                        <ProfileForm :user="user" :cancelable="!needsAddress" @saved="editingAddress = false" @cancel="editingAddress = false" />
                    </template>
                    <template v-else>
                        <DeliveryAddress class="mt-1" :name="user.name" :phone="user.phone" :address="user.address" />
                        <button type="button" class="min-h-11 font-semibold text-brand underline-offset-4 hover:underline" @click="editingAddress = true">
                            Alterar entrega
                        </button>

                        <form novalidate @submit.prevent="placeOrder">
                            <fieldset class="mt-4" :aria-describedby="errors.payment_method ? 'payment-error' : undefined">
                                <legend class="font-semibold">Forma de pagamento</legend>
                                <label
                                    v-for="method in paymentMethods"
                                    :key="method.value"
                                    class="mt-2 flex min-h-11 cursor-pointer items-center gap-3 rounded-md border bg-white px-3 has-checked:border-brand has-checked:font-semibold"
                                    :class="errors.payment_method ? 'border-danger' : 'border-line'"
                                >
                                    <input v-model="values.payment_method" type="radio" name="payment_method" :value="method.value" class="size-4 accent-brand" />
                                    {{ method.label }}
                                </label>
                                <p v-if="errors.payment_method" id="payment-error" role="alert" class="mt-2 font-medium text-danger">Escolha a forma de pagamento.</p>
                            </fieldset>

                            <p v-if="message || otherError" role="alert" class="mt-4 font-medium text-danger">{{ message || otherError }}</p>
                            <p v-else-if="unavailable" class="mt-4 font-medium text-danger">Remova os produtos indisponíveis para finalizar.</p>
                            <SubmitButton class="mt-5 w-full" :submitting="submitting || unavailable">
                                {{ submitting ? 'Enviando pedido…' : 'Finalizar pedido' }}
                            </SubmitButton>
                        </form>
                    </template>
                </template>
            </section>
        </div>
    </div>
</template>
