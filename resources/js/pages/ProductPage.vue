<script setup>
import { computed, ref, watch } from 'vue';
import AddToCartButton from '../components/AddToCartButton.vue';
import LoadError from '../components/LoadError.vue';
import ProductPrice from '../components/ProductPrice.vue';
import QuantityInput from '../components/QuantityInput.vue';
import { useAsync } from '../composables/useAsync';
import { fetchProduct } from '../services/api';
import { discountPercent } from '../utils/price';
import { setPageTitle } from '../utils/title';
import { formatVolume } from '../utils/volume';

const props = defineProps({
    slug: { type: String, required: true },
});

const quantity = ref(1);
const { data: product, loading, error, load } = useAsync(() => fetchProduct(props.slug), null);
const notFound = computed(() => error.value?.status === 404);

watch(
    () => props.slug,
    () => {
        product.value = null;
        quantity.value = 1;
        load();
    },
);
watch(product, (value) => value && setPageTitle(value.name));
</script>

<template>
    <div class="container-page py-8 lg:py-10" :aria-busy="loading">
        <nav aria-label="Você está em" class="flex flex-wrap items-center gap-x-2 [&_a]:inline-flex [&_a]:min-h-11 [&_a]:items-center [&_a]:text-brand [&_a]:underline-offset-4 [&_a:hover]:underline">
            <RouterLink :to="{ name: 'catalog' }">Catálogo</RouterLink>
            <template v-if="product?.category">
                <span aria-hidden="true">/</span>
                <RouterLink :to="{ name: 'catalog', query: { categoria: product.category.slug } }">{{ product.category.name }}</RouterLink>
            </template>
        </nav>

        <div v-if="notFound" class="py-10">
            <h1 class="text-5xl">Produto não encontrado</h1>
            <p class="mt-4 text-lg">Ele pode ter saído de linha ou o endereço está errado.</p>
            <RouterLink :to="{ name: 'catalog' }" class="mt-6 inline-flex min-h-11 items-center rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-dark">
                Ver catálogo
            </RouterLink>
        </div>
        <LoadError v-else-if="error" @retry="load" />
        <div v-else-if="!product" class="mt-3 grid gap-8 md:grid-cols-2">
            <div class="aspect-square animate-pulse rounded-lg bg-surface motion-reduce:animate-none" />
        </div>

        <article v-else class="mt-3 grid gap-8 md:grid-cols-2 lg:gap-14">
            <img
                :src="product.image_url"
                :alt="product.name"
                width="600"
                height="600"
                class="aspect-square w-full rounded-lg bg-[#f1f3f5] object-contain md:max-h-[36rem]"
            />

            <div class="min-w-0">
                <p v-if="product.brand" class="text-lg text-muted">{{ product.brand }}</p>
                <h1 class="mt-1 text-4xl break-words lg:text-5xl">{{ product.name }}</h1>

                <p v-if="product.promotional_price" class="mt-6 inline-block rounded-md bg-sun px-3 py-1 font-semibold">
                    Promoção: {{ discountPercent(product) }}% de desconto
                </p>
                <ProductPrice :product="product" class="mt-3 [&_s]:text-lg [&_strong]:text-5xl" :class="{ 'mt-6': !product.promotional_price }" />

                <div class="mt-6 flex flex-wrap gap-3">
                    <QuantityInput v-if="product.in_stock" v-model="quantity" />
                    <AddToCartButton :product="product" :quantity="quantity" class="h-12 flex-1 sm:max-w-xs" />
                </div>
                <p v-if="!product.in_stock" class="mt-3 text-muted">Este produto está sem estoque no momento.</p>

                <dl class="mt-8 border-t border-line [&>div]:flex [&>div]:justify-between [&>div]:gap-6 [&>div]:border-b [&>div]:border-line [&>div]:py-3 [&_dd]:text-right [&_dd]:font-medium [&_dt]:text-muted">
                    <div>
                        <dt>Volume</dt>
                        <dd>{{ formatVolume(product.volume_ml) }}</dd>
                    </div>
                    <div>
                        <dt>Unidades por embalagem</dt>
                        <dd>{{ product.units_per_package }}</dd>
                    </div>
                </dl>

                <template v-if="product.description">
                    <h2 class="mt-8 text-2xl">Descrição</h2>
                    <p class="mt-2 max-w-prose whitespace-pre-line">{{ product.description }}</p>
                </template>

                <p v-if="product.is_alcoholic" class="mt-6 text-sm text-muted">Bebida alcoólica. Venda proibida para menores de 18 anos.</p>
            </div>
        </article>
    </div>
</template>
