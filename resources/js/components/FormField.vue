<script setup>
defineOptions({ inheritAttrs: false });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
    wrapperClass: { type: String, default: '' }, // posição na grade do formulário
    options: { type: Array, default: null }, // se informado, vira uma lista: textos ou { value, label }
    placeholder: { type: String, default: undefined }, // na lista, é o texto da opção vazia
    multiline: { type: Boolean, default: false },
});

const model = defineModel({ type: String, default: '' });
</script>

<template>
    <div :class="wrapperClass">
        <label :for="id" class="font-medium">{{ label }}</label>
        <component
            :is="options ? 'select' : multiline ? 'textarea' : 'input'"
            :id="id"
            v-bind="$attrs"
            :value="model"
            :placeholder="options ? undefined : placeholder"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error ? `${id}-error` : hint ? `${id}-hint` : undefined"
            class="mt-1 block w-full rounded-md border bg-white px-3"
            :class="[error ? 'border-danger' : 'border-field', multiline ? 'min-h-28 py-2' : 'h-12']"
            @input="model = $event.target.value"
        >
            <template v-if="options">
                <option value="">{{ placeholder ?? 'Escolha' }}</option>
                <option v-for="option in options" :key="option.value ?? option" :value="option.value ?? option" :selected="(option.value ?? option) === model">
                    {{ option.label ?? option }}
                </option>
            </template>
        </component>
        <p v-if="error" :id="`${id}-error`" class="mt-1 text-sm font-medium text-danger">{{ error }}</p>
        <p v-else-if="hint" :id="`${id}-hint`" class="mt-1 text-sm text-muted">{{ hint }}</p>
    </div>
</template>
