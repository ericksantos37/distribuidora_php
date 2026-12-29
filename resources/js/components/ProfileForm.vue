<script setup>
import { useAuth } from '../composables/useAuth';
import { useForm } from '../composables/useForm';
import { STATES, formatPhone, formatZipCode } from '../utils/address';
import FormField from './FormField.vue';
import SubmitButton from './SubmitButton.vue';

const props = defineProps({
    user: { type: Object, required: true },
    cancelable: { type: Boolean, default: true },
});
const emit = defineEmits(['saved', 'cancel']);

const { updateUser } = useAuth();
const { address } = props.user;
const { values, errors, message, submitting, submit } = useForm({
    name: props.user.name,
    phone: formatPhone(props.user.phone),
    zip_code: formatZipCode(address.zip_code),
    street: address.street ?? '',
    number: address.number ?? '',
    complement: address.complement ?? '',
    neighborhood: address.neighborhood ?? '',
    city: address.city ?? '',
    state: address.state ?? '',
});

const save = () =>
    submit(async (data) => {
        await updateUser(data);
        emit('saved');
    });
</script>

<template>
    <form class="grid gap-5 sm:grid-cols-6" novalidate @submit.prevent="save">
        <FormField id="name" wrapper-class="sm:col-span-6" v-model="values.name" label="Nome" autocomplete="name" maxlength="255" :error="errors.name" />
        <FormField id="phone" wrapper-class="sm:col-span-3" v-model="values.phone" label="Telefone com DDD" type="tel" autocomplete="tel-national" maxlength="20" :error="errors.phone" />
        <FormField id="zip_code" wrapper-class="sm:col-span-3" v-model="values.zip_code" label="CEP" inputmode="numeric" autocomplete="postal-code" maxlength="9" :error="errors.zip_code" />
        <FormField id="street" wrapper-class="sm:col-span-4" v-model="values.street" label="Rua" autocomplete="address-line1" maxlength="255" :error="errors.street" />
        <FormField id="number" wrapper-class="sm:col-span-2" v-model="values.number" label="Número" maxlength="20" hint="Use S/N se não houver." :error="errors.number" />
        <FormField id="complement" wrapper-class="sm:col-span-3" v-model="values.complement" label="Complemento (opcional)" autocomplete="address-line2" maxlength="100" :error="errors.complement" />
        <FormField id="neighborhood" wrapper-class="sm:col-span-3" v-model="values.neighborhood" label="Bairro" autocomplete="address-level3" maxlength="100" :error="errors.neighborhood" />
        <FormField id="city" wrapper-class="sm:col-span-4" v-model="values.city" label="Cidade" autocomplete="address-level2" maxlength="100" :error="errors.city" />
        <FormField id="state" wrapper-class="sm:col-span-2" v-model="values.state" label="Estado" autocomplete="address-level1" :options="STATES" :error="errors.state" />

        <p v-if="message" role="alert" class="font-medium text-danger sm:col-span-6">{{ message }}</p>
        <div class="flex flex-wrap gap-3 sm:col-span-6">
            <SubmitButton :submitting="submitting">{{ submitting ? 'Salvando…' : 'Salvar' }}</SubmitButton>
            <button v-if="cancelable" type="button" class="min-h-12 rounded-md border border-ink px-6 font-semibold hover:bg-surface" @click="$emit('cancel')">Cancelar</button>
        </div>
    </form>
</template>
