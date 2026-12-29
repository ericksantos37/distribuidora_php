<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import FormField from '../../components/FormField.vue';
import SubmitButton from '../../components/SubmitButton.vue';
import ConfirmButton from '../../components/panel/ConfirmButton.vue';
import LoadState from '../../components/panel/LoadState.vue';
import { useAsync } from '../../composables/useAsync';
import { useAuth } from '../../composables/useAuth';
import { useForm } from '../../composables/useForm';
import * as api from '../../services/adminApi';
import { actionMessage } from '../../utils/errors';

const props = defineProps({
    id: { type: String, default: null }, // sem id = produto novo
});

const MAX_IMAGE_BYTES = 2 * 1024 * 1024;
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const route = useRoute();
const router = useRouter();
const { isAdmin } = useAuth();

const { values, errors, message, submitting, submit } = useForm({
    name: '',
    category_id: '',
    brand: '',
    description: '',
    volume_ml: '',
    units_per_package: '1',
    price: '',
    promotional_price: '',
    stock: '0',
    is_alcoholic: false,
    is_active: true,
});

const image = reactive({ current: null, file: null, preview: null, remove: false, error: '' });
const shownImage = computed(() => image.preview ?? (image.remove ? null : image.current));
const saved = ref(false);
const deleting = ref(false);
const deleteError = ref('');

const toField = (value) => (value === null || value === undefined ? '' : String(value));
const priceToField = (value) => toField(value).replace('.', ',');
/** Aceita 42,90 / 42.90 / 1.234,56 */
const priceToApi = (value) => (value.includes(',') ? value.replaceAll('.', '').replace(',', '.') : value).trim();

function fill(product) {
    for (const field of ['name', 'brand', 'description', 'volume_ml', 'units_per_package', 'stock']) {
        values[field] = toField(product[field]);
    }

    values.category_id = toField(product.category?.id);
    values.price = priceToField(product.price);
    values.promotional_price = priceToField(product.promotional_price);
    values.is_alcoholic = product.is_alcoholic;
    values.is_active = product.is_active;
    clearSelectedFile();
    image.current = product.image_url;
    image.remove = false;
}

const { data, error, load } = useAsync(async () => {
    const [categories, product] = await Promise.all([api.fetchCategories(), props.id ? api.fetchProduct(props.id) : null]);

    if (product) {
        fill(product);
    }

    return { categories };
}, null);

// Depois de cadastrar, a mesma tela passa a editar o produto criado.
watch(() => props.id, load);

function clearSelectedFile() {
    if (image.preview) {
        URL.revokeObjectURL(image.preview);
    }

    image.file = null;
    image.preview = null;
    image.error = '';
}

function chooseImage(event) {
    const [file] = event.target.files;
    event.target.value = ''; // permite escolher o mesmo arquivo de novo

    if (!file) {
        return;
    }

    clearSelectedFile();

    if (!IMAGE_TYPES.includes(file.type)) {
        image.error = 'Escolha uma imagem JPG, PNG ou WebP.';
    } else if (file.size > MAX_IMAGE_BYTES) {
        image.error = 'A imagem deve ter no máximo 2 MB.';
    } else {
        image.file = file;
        image.preview = URL.createObjectURL(file);
        image.remove = false;
    }
}

function removeImage() {
    clearSelectedFile();
    image.remove = true;
}

/** Devolve false se o produto foi salvo mas a imagem não. */
async function saveImage(id) {
    try {
        if (image.file) {
            await api.uploadProductImage(id, image.file);
        } else if (image.remove && image.current) {
            await api.deleteProductImage(id);
        }

        return true;
    } catch (reason) {
        console.error(reason);

        return false;
    }
}

const save = () => {
    saved.value = false;

    return submit(async (form) => {
        const payload = { ...form, price: priceToApi(form.price), promotional_price: priceToApi(form.promotional_price) };
        const product = props.id ? await api.updateProduct(props.id, payload) : await api.createProduct(payload);
        const imageSaved = await saveImage(product.id);
        const query = imageSaved ? {} : { foto: 'erro' };

        if (props.id) {
            await router.replace({ query });
            await load();
        } else {
            await router.replace({ name: 'panel-product', params: { id: product.id }, query });
        }

        saved.value = imageSaved;
    });
};

async function remove() {
    deleting.value = true;
    deleteError.value = '';

    try {
        await api.deleteProduct(props.id);
        await router.push({ name: 'panel-products' });
    } catch (reason) {
        console.error(reason);
        deleteError.value = actionMessage(reason);
    } finally {
        deleting.value = false;
    }
}

onBeforeUnmount(clearSelectedFile);
</script>

<template>
    <RouterLink :to="{ name: 'panel-products' }" class="inline-flex min-h-11 items-center text-brand underline-offset-4 hover:underline">Produtos</RouterLink>
    <h1 class="text-4xl">{{ id ? 'Editar produto' : 'Novo produto' }}</h1>

    <LoadState :ready="data !== null" :error="error" @retry="load">
        <p v-if="saved" role="status" class="mt-5 rounded-md bg-brand px-4 py-3 font-medium text-white">Produto salvo.</p>
        <p v-if="route.query.foto === 'erro'" role="alert" class="mt-5 rounded-md bg-sun px-4 py-3 font-medium">
            O produto foi salvo, mas a imagem não. Escolha a imagem e salve de novo.
        </p>
        <p v-if="!data.categories.length" class="mt-5 rounded-md bg-sun px-4 py-3 font-medium">
            Cadastre uma <RouterLink :to="{ name: 'panel-categories' }" class="underline">categoria</RouterLink> antes de criar produtos.
        </p>

        <form class="mt-6 grid gap-x-10 gap-y-8 xl:grid-cols-[minmax(0,1fr)_17rem]" novalidate @submit.prevent="save">
            <div class="grid content-start gap-5 sm:grid-cols-6">
                <FormField id="name" v-model="values.name" wrapper-class="sm:col-span-6" label="Nome" maxlength="200" :error="errors.name" />
                <FormField
                    id="category_id"
                    v-model="values.category_id"
                    wrapper-class="sm:col-span-3"
                    label="Categoria"
                    :options="data.categories.map((category) => ({ value: String(category.id), label: category.name }))"
                    :error="errors.category_id"
                />
                <FormField id="brand" v-model="values.brand" wrapper-class="sm:col-span-3" label="Marca (opcional)" maxlength="100" :error="errors.brand" />
                <FormField id="price" v-model="values.price" wrapper-class="sm:col-span-2" label="Preço (R$)" inputmode="decimal" :error="errors.price" />
                <FormField
                    id="promotional_price"
                    v-model="values.promotional_price"
                    wrapper-class="sm:col-span-2"
                    label="Promoção (R$)"
                    inputmode="decimal"
                    hint="Vazio = sem promoção."
                    :error="errors.promotional_price"
                />
                <FormField id="stock" v-model="values.stock" wrapper-class="sm:col-span-2" label="Estoque" inputmode="numeric" :error="errors.stock" />
                <FormField id="volume_ml" v-model="values.volume_ml" wrapper-class="sm:col-span-3" label="Volume (ml)" inputmode="numeric" hint="2 litros = 2000." :error="errors.volume_ml" />
                <FormField
                    id="units_per_package"
                    v-model="values.units_per_package"
                    wrapper-class="sm:col-span-3"
                    label="Unidades por embalagem"
                    inputmode="numeric"
                    :error="errors.units_per_package"
                />
                <FormField id="description" v-model="values.description" wrapper-class="sm:col-span-6" label="Descrição (opcional)" multiline maxlength="5000" :error="errors.description" />
                <div class="sm:col-span-6">
                    <label class="flex min-h-11 items-center gap-3"><input v-model="values.is_active" type="checkbox" class="size-5 accent-brand" /> Mostrar na loja</label>
                    <label class="flex min-h-11 items-center gap-3"><input v-model="values.is_alcoholic" type="checkbox" class="size-5 accent-brand" /> Bebida alcoólica</label>
                </div>
            </div>

            <fieldset class="content-start">
                <legend class="font-medium">Imagem</legend>
                <img
                    :src="shownImage ?? '/images/sem-foto.svg'"
                    :alt="shownImage ? 'Imagem do produto' : 'Produto sem foto'"
                    width="600"
                    height="600"
                    class="mt-1 aspect-square w-full max-w-68 rounded-lg bg-[#f1f3f5] object-contain"
                />
                <div class="mt-3 flex flex-wrap gap-3">
                    <label class="inline-flex min-h-11 cursor-pointer items-center rounded-md border border-ink px-4 font-semibold hover:bg-surface has-focus-visible:outline-3 has-focus-visible:outline-offset-2">
                        {{ shownImage ? 'Trocar imagem' : 'Escolher imagem' }}
                        <input id="image" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="chooseImage" />
                    </label>
                    <button v-if="shownImage" type="button" class="min-h-11 px-2 font-semibold text-brand underline-offset-4 hover:underline" @click="removeImage">Remover</button>
                </div>
                <p v-if="image.error" role="alert" class="mt-2 text-sm font-medium text-danger">{{ image.error }}</p>
                <p v-else class="mt-2 text-sm text-muted">JPG, PNG ou WebP de até 2 MB. A imagem muda quando você salvar.</p>
            </fieldset>

            <div class="xl:col-span-2">
                <p v-if="message" role="alert" class="mb-4 font-medium text-danger">{{ message }}</p>
                <SubmitButton :submitting="submitting">{{ submitting ? 'Salvando…' : 'Salvar produto' }}</SubmitButton>
            </div>
        </form>

        <div v-if="id && isAdmin" class="mt-10 border-t border-line pt-6">
            <p class="mb-3 text-muted">Excluir é definitivo. Para só tirar da loja, desmarque “Mostrar na loja”.</p>
            <ConfirmButton label="Excluir produto" question="Excluir este produto?" :busy="deleting" @confirm="remove" />
            <p v-if="deleteError" role="alert" class="mt-3 font-medium text-danger">{{ deleteError }}</p>
        </div>
    </LoadState>
</template>
