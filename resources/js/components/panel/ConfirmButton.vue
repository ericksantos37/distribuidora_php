<script setup>
import { ref } from 'vue';

defineProps({
    label: { type: String, required: true },
    question: { type: String, required: true },
    busy: { type: Boolean, default: false },
});
const emit = defineEmits(['confirm']);

const asking = ref(false);

function confirm() {
    asking.value = false;
    emit('confirm');
}
</script>

<template>
    <button
        v-if="!asking"
        type="button"
        class="min-h-11 rounded-md border border-danger px-4 font-semibold text-danger hover:bg-danger hover:text-white disabled:opacity-60"
        :disabled="busy"
        @click="asking = true"
    >
        {{ label }}
    </button>
    <span v-else role="group" :aria-label="question" class="inline-flex flex-wrap items-center gap-2">
        <span class="font-medium">{{ question }}</span>
        <button type="button" class="min-h-11 rounded-md bg-danger px-4 font-semibold text-white" @click="confirm">Sim</button>
        <button type="button" class="min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface" @click="asking = false">Não</button>
    </span>
</template>
