<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import FormField from '../../components/FormField.vue';
import PaginationNav from '../../components/PaginationNav.vue';
import LoadState from '../../components/panel/LoadState.vue';
import { useAsync } from '../../composables/useAsync';
import { fetchCategories, fetchProducts } from '../../services/adminApi';
import { formatPrice } from '../../utils/price';

const SITUATIONS = [
    { value: 'active', label: 'Ativos' },
    { value: 'inactive', label: 'Inativos' },
    { value: 'out_of_stock', label: 'Sem estoque' },
    { value: 'on_sale', label: 'Em promoção' },
];

const route = useRoute();
const router = useRouter();
const text = (value) => (typeof value === 'string' ? value : '');

const filters = computed(() => ({
    busca: text(route.query.busca),
    categoria: text(route.query.categoria),
    situacao: text(route.query.situacao),
    pagina: Math.max(Number.parseInt(route.query.pagina, 10) || 1, 1),
}));
const search = ref(filters.value.busca);

const { data: categories } = useAsync(fetchCategories, []);
const { data: result, loading, error, load } = useAsync(() => {
    const { busca, categoria, situacao, pagina } = filters.value;

    return fetchProducts({
        search: busca,
        category: categoria,
        status: situacao === 'on_sale' ? '' : situacao,
        onSale: situacao === 'on_sale',
        page: pagina,
    });
}, null);

watch(
    () => route.query,
    () => {
        if (route.name === 'panel-products') {
            search.value = filters.value.busca;
            load();
        }
    },
);

function apply(changes) {
    const query = { ...filters.value, pagina: 1, ...changes };

    router.push({
        name: 'panel-products',
        query: Object.fromEntries(Object.entries(query).filter(([key, value]) => value && !(key === 'pagina' && value === 1))),
    });
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-4xl">Produtos</h1>
        <RouterLink :to="{ name: 'panel-product-new' }" class="inline-flex min-h-11 items-center rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-dark">
            Novo produto
        </RouterLink>
    </div>

    <form role="search" class="mt-5 grid items-end gap-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_12rem_11rem_auto]" @submit.prevent="apply({ busca: search.trim() })">
        <FormField id="panel-search" v-model="search" label="Nome ou marca" type="search" maxlength="100" />
        <FormField
            id="panel-category"
            label="Categoria"
            placeholder="Todas"
            :model-value="filters.categoria"
            :options="categories.map(({ slug, name }) => ({ value: slug, label: name }))"
            @update:model-value="apply({ categoria: $event, busca: search.trim() })"
        />
        <FormField
            id="panel-situation"
            label="Situação"
            placeholder="Todas"
            :model-value="filters.situacao"
            :options="SITUATIONS"
            @update:model-value="apply({ situacao: $event, busca: search.trim() })"
        />
        <button type="submit" class="h-12 rounded-md border border-ink px-5 font-semibold hover:bg-surface">Buscar</button>
    </form>

    <LoadState :ready="result !== null" :error="error" @retry="load">
        <p role="status" class="mt-6 text-muted">{{ result.meta.total }} {{ result.meta.total === 1 ? 'produto' : 'produtos' }}</p>
        <ul class="mt-2 border-t border-line" :class="{ 'opacity-50': loading }">
            <li v-for="product in result.data" :key="product.id" class="border-b border-line">
                <RouterLink
                    :to="{ name: 'panel-product', params: { id: product.id } }"
                    class="grid grid-cols-[3.5rem_minmax(0,1fr)] items-center gap-x-4 gap-y-1 py-3 hover:bg-surface sm:grid-cols-[3.5rem_minmax(0,1fr)_8rem_7rem_6rem] sm:px-2"
                >
                    <img
                        :src="product.image_url ?? '/images/sem-foto.svg'"
                        alt=""
                        width="56"
                        height="56"
                        class="row-span-2 size-14 rounded bg-[#f1f3f5] object-contain sm:row-span-1"
                    />
                    <span class="min-w-0">
                        <span class="block font-medium wrap-anywhere">{{ product.name }}</span>
                        <span class="block text-sm text-muted">{{ product.category?.name }}</span>
                    </span>
                    <span class="col-start-2 flex flex-wrap gap-x-4 sm:contents">
                        <span class="tabular-nums sm:text-right">
                            {{ formatPrice(product.promotional_price ?? product.price) }}
                            <span v-if="product.promotional_price" class="block text-sm text-muted">em promoção</span>
                        </span>
                        <span class="tabular-nums sm:text-right" :class="{ 'font-semibold text-danger': product.stock === 0 }">
                            {{ product.stock === 0 ? 'Sem estoque' : `${product.stock} unid.` }}
                        </span>
                        <span class="sm:text-right" :class="product.is_active ? 'text-ink' : 'font-semibold text-muted'">{{ product.is_active ? 'Ativo' : 'Inativo' }}</span>
                    </span>
                </RouterLink>
            </li>
        </ul>
        <p v-if="!result.data.length" class="mt-4">Nenhum produto encontrado com esses filtros.</p>
        <PaginationNav :page="filters.pagina" :last-page="result.meta.last_page" @change="apply({ pagina: $event })" />
    </LoadState>
</template>
