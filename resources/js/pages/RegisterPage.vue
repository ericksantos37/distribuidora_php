<script setup>
import { useRoute, useRouter } from 'vue-router';
import FormField from '../components/FormField.vue';
import SubmitButton from '../components/SubmitButton.vue';
import { useAuth } from '../composables/useAuth';
import { useForm } from '../composables/useForm';
import { returnPath } from '../utils/redirect';

const route = useRoute();
const router = useRouter();
const { signUp } = useAuth();
const { values, errors, message, submitting, submit } = useForm({ name: '', email: '', password: '', password_confirmation: '' });

const create = () =>
    submit(async (data) => {
        await signUp(data);
        await router.push(returnPath(route));
    });
</script>

<template>
    <div class="container-page max-w-md py-12">
        <h1 class="text-5xl">Criar conta</h1>
        <p class="mt-3 text-muted">Telefone e endereço só serão pedidos quando você fizer um pedido.</p>
        <form class="mt-6 grid gap-5" novalidate @submit.prevent="create">
            <FormField id="name" v-model="values.name" label="Nome" autocomplete="name" maxlength="255" :error="errors.name" />
            <FormField id="email" v-model="values.email" label="E-mail" type="email" autocomplete="email" maxlength="255" :error="errors.email" />
            <FormField id="password" v-model="values.password" label="Senha" type="password" autocomplete="new-password" hint="Pelo menos 8 caracteres." :error="errors.password" />
            <FormField id="password_confirmation" v-model="values.password_confirmation" label="Repita a senha" type="password" autocomplete="new-password" />
            <p v-if="message" role="alert" class="font-medium text-danger">{{ message }}</p>
            <SubmitButton :submitting="submitting">{{ submitting ? 'Criando conta…' : 'Criar conta' }}</SubmitButton>
        </form>
        <p class="mt-6">
            Já tem conta?
            <RouterLink :to="{ name: 'login', query: route.query }" class="font-semibold text-brand underline underline-offset-4">Entrar</RouterLink>
        </p>
    </div>
</template>
