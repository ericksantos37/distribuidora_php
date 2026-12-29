<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { useCart } from '../composables/useCart';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    product: { type: Object, required: true },
    quantity: { type: Number, default: 1 },
});

const { add } = useCart();
const feedback = ref('');
let timer;

function addToCart() {
    feedback.value = add(props.product, props.quantity) ? 'Adicionado' : 'Carrinho cheio';
    clearTimeout(timer);
    timer = setTimeout(() => (feedback.value = ''), 1800);
}

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <button
        v-bind="$attrs"
        type="button"
        class="min-h-11 rounded-md bg-brand px-4 py-2 leading-tight font-semibold text-white hover:bg-brand-dark disabled:bg-surface disabled:text-muted"
        :disabled="!product.in_stock"
        :aria-label="product.in_stock ? `Adicionar ${product.name} ao carrinho` : `${product.name} esgotado`"
        @click="addToCart"
    >
        <template v-if="!product.in_stock">Esgotado</template>
        <template v-else>{{ feedback || 'Adicionar ao carrinho' }}</template>
    </button>
    <span class="sr-only" role="status">{{ feedback ? `${product.name}: ${feedback}` : '' }}</span>
</template>
