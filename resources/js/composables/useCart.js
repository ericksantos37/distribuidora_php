import { computed, ref, watch } from 'vue';

const STORAGE_KEY = 'cart';
// Mesmos limites da API
export const MAX_QUANTITY = 1000;
const MAX_ITEMS = 50;

function readSavedCart() {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY));

        return Array.isArray(saved) ? saved.filter((item) => item?.id && item.quantity > 0) : [];
    } catch {
        return [];
    }
}

// Fora da função: todas as telas compartilham o mesmo carrinho.
const items = ref(readSavedCart());

watch(
    items,
    (value) => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(value));
        } catch {
            // Sem espaço ou navegação privada: o carrinho vale só até fechar a página.
        }
    },
    { deep: true },
);

export function useCart() {
    const count = computed(() => items.value.reduce((total, item) => total + item.quantity, 0));

    // O preço não é guardado: a tela do carrinho busca o valor atual na API.
    // Devolve false se o carrinho já tiver o máximo de produtos diferentes.
    function add(product, quantity = 1) {
        const item = items.value.find(({ id }) => id === product.id);

        if (item) {
            item.quantity = Math.min(item.quantity + quantity, MAX_QUANTITY);
        } else if (items.value.length >= MAX_ITEMS) {
            return false;
        } else {
            items.value.push({ id: product.id, slug: product.slug, name: product.name, quantity });
        }

        return true;
    }

    function setQuantity(id, quantity) {
        const item = items.value.find((entry) => entry.id === id);

        if (item) {
            item.quantity = quantity;
        }
    }

    function remove(id) {
        items.value = items.value.filter((item) => item.id !== id);
    }

    function clear() {
        items.value = [];
    }

    return { items, count, add, setQuantity, remove, clear };
}
