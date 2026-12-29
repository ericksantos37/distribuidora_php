<script setup>
import { computed, ref } from 'vue';
import ProfileForm from '../components/ProfileForm.vue';
import { useAsync } from '../composables/useAsync';
import { useAuth } from '../composables/useAuth';
import { formatPhone, formatZipCode } from '../utils/address';

const ROLES = { employee: 'Funcionário', admin: 'Administrador' };

const { user, loadUser } = useAuth();
const { error, load } = useAsync(loadUser, null);
const editing = ref(false);
const saved = ref(false);

const personal = computed(() => [
    ['Nome', user.value.name],
    ['E-mail', user.value.email],
    ['Telefone', formatPhone(user.value.phone)],
    ...(ROLES[user.value.role] ? [['Tipo de conta', ROLES[user.value.role]]] : []),
]);

const delivery = computed(() => {
    const { address } = user.value;

    return [
        ['CEP', formatZipCode(address.zip_code)],
        ['Rua', address.street],
        ['Número', address.number],
        ['Complemento', address.complement],
        ['Bairro', address.neighborhood],
        ['Cidade', address.city],
        ['Estado', address.state],
    ];
});

function edit() {
    saved.value = false;
    editing.value = true;
}

function onSaved() {
    saved.value = true;
    editing.value = false;
}
</script>

<template>
    <div class="container-page max-w-4xl py-10">
        <h1 class="text-5xl">Minha conta</h1>

        <div v-if="error && !user" role="alert" class="mt-6">
            <p>Não foi possível carregar seus dados.</p>
            <button type="button" class="mt-3 min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface" @click="load">Tentar de novo</button>
        </div>
        <p v-else-if="!user" class="mt-6 text-muted">Carregando seus dados…</p>

        <template v-else>
            <p v-if="saved" role="status" class="mt-6 rounded-md bg-brand px-4 py-3 font-medium text-white">Dados salvos.</p>
            <p v-if="user.missing_delivery_fields.length && !editing" class="mt-6 rounded-md bg-sun px-4 py-3 font-medium">
                Complete seu telefone e endereço para poder fazer pedidos.
            </p>

            <ProfileForm v-if="editing" class="mt-8" :user="user" @saved="onSaved" @cancel="editing = false" />
            <template v-else>
                <div class="mt-8 grid gap-x-12 gap-y-8 md:grid-cols-2">
                    <section v-for="[title, rows] in [['Dados pessoais', personal], ['Endereço de entrega', delivery]]" :key="title">
                        <h2 class="text-2xl">{{ title }}</h2>
                        <dl class="mt-3 border-t border-line">
                            <div v-for="[label, value] in rows" :key="label" class="flex justify-between gap-6 border-b border-line py-3">
                                <dt class="text-muted">{{ label }}</dt>
                                <dd class="min-w-0 text-right font-medium wrap-anywhere" :class="{ 'font-normal text-muted': !value }">{{ value || 'Não informado' }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>
                <button type="button" class="mt-8 min-h-12 rounded-md bg-brand px-6 font-semibold text-white hover:bg-brand-dark" @click="edit">Editar dados</button>
            </template>
        </template>
    </div>
</template>
