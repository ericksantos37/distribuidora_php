<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { fetchSuggestions } from '../services/api';

const props = defineProps({
    term: { type: String, default: '' },
    category: { type: String, default: '' },
});
const emit = defineEmits(['search']);

const DEBOUNCE_MS = 250;

const router = useRouter();
const text = ref(props.term);
const suggestions = ref([]);
const open = ref(false);
const active = ref(-1);
let timer;
let lastRequest = 0;

watch(
    () => props.term,
    (term) => (text.value = term),
);

function close() {
    clearTimeout(timer);
    lastRequest++; // descarta uma resposta que ainda esteja a caminho
    open.value = false;
    active.value = -1;
}

function onInput() {
    close();
    const search = text.value.trim();

    if (!search) {
        suggestions.value = [];

        return;
    }

    const request = lastRequest;
    timer = setTimeout(async () => {
        try {
            const result = await fetchSuggestions({ search, category: props.category });

            if (request === lastRequest) {
                suggestions.value = result;
                open.value = result.length > 0;
            }
        } catch (error) {
            console.error(error); // sem sugestões, a busca normal continua funcionando
        }
    }, DEBOUNCE_MS);
}

function move(step) {
    if (!open.value) {
        return;
    }

    // -1 é o próprio campo de texto
    const total = suggestions.value.length + 1;
    active.value = ((active.value + 1 + step + total) % total) - 1;
}

function goToProduct(product) {
    close();
    router.push({ name: 'product', params: { slug: product.slug } });
}

function submit() {
    if (open.value && active.value >= 0) {
        goToProduct(suggestions.value[active.value]);

        return;
    }

    close();
    emit('search', text.value.trim());
}

onBeforeUnmount(close);
</script>

<template>
    <form role="search" class="flex gap-2" @submit.prevent="submit">
        <div class="relative min-w-0 flex-1">
            <label for="product-search" class="sr-only">Pesquisar produto</label>
            <input
                id="product-search"
                v-model="text"
                type="search"
                role="combobox"
                autocomplete="off"
                maxlength="100"
                placeholder="Pesquisar por nome ou marca"
                aria-autocomplete="list"
                aria-controls="product-suggestions"
                :aria-expanded="open"
                :aria-activedescendant="active >= 0 ? `suggestion-${active}` : undefined"
                class="h-12 w-full rounded-md border border-field bg-white px-4 placeholder:text-muted"
                @input="onInput"
                @keydown.down.prevent="move(1)"
                @keydown.up.prevent="move(-1)"
                @keydown.esc="close"
                @blur="close"
            />
            <ul
                v-show="open"
                id="product-suggestions"
                role="listbox"
                aria-label="Sugestões"
                class="absolute inset-x-0 top-full z-10 mt-1 max-h-96 overflow-y-auto rounded-md border border-line bg-white py-1 shadow-lg"
            >
                <!-- mousedown.prevent: evita que o campo perca o foco antes do clique -->
                <li
                    v-for="(product, index) in suggestions"
                    :id="`suggestion-${index}`"
                    :key="product.slug"
                    role="option"
                    :aria-selected="index === active"
                    class="flex cursor-pointer items-center gap-3 px-3 py-2"
                    :class="{ 'bg-sun': index === active }"
                    @mousedown.prevent
                    @mousemove="active = index"
                    @click="goToProduct(product)"
                >
                    <img :src="product.image_url" alt="" width="40" height="40" class="size-10 shrink-0 rounded bg-[#f1f3f5] object-contain" />
                    <span class="min-w-0">
                        <span class="block leading-snug">{{ product.name }}</span>
                        <span class="block text-sm" :class="index === active ? 'text-ink' : 'text-muted'">{{ product.category?.name }}</span>
                    </span>
                </li>
            </ul>
        </div>
        <button type="submit" class="h-12 rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-dark">Buscar</button>
    </form>
</template>
