<script setup>
import { useRoute, useRouter } from 'vue-router';
import FormField from '../components/FormField.vue';
import SubmitButton from '../components/SubmitButton.vue';
import { useAuth } from '../composables/useAuth';
import { useForm } from '../composables/useForm';
import { returnPath } from '../utils/redirect';

const route = useRoute();
const router = useRouter();
const { signIn, isStaff } = useAuth();
const { values, errors, message, submitting, submit } = useForm({ email: '', password: '' });

const enter = () =>
    submit(async (credentials) => {
        await signIn(credentials);
        // Funcionário e admin escolhem entre o painel e a loja.
        await router.push(isStaff.value ? { name: 'choose', query: route.query } : returnPath(route));
    });
</script>

<template>
    <div class="container-page max-w-md py-12">
        <h1 class="text-5xl">Entrar</h1>
        <form class="mt-6 grid gap-5" novalidate @submit.prevent="enter">
            <FormField id="email" v-model="values.email" label="E-mail" type="email" autocomplete="email" :error="errors.email" />
            <FormField id="password" v-model="values.password" label="Senha" type="password" autocomplete="current-password" :error="errors.password" />
            <p v-if="message" role="alert" class="font-medium text-danger">{{ message }}</p>
            <SubmitButton :submitting="submitting">{{ submitting ? 'Entrando…' : 'Entrar' }}</SubmitButton>
        </form>
        <p class="mt-6">
            Ainda não tem conta?
            <RouterLink :to="{ name: 'register', query: route.query }" class="font-semibold text-brand underline underline-offset-4">Criar conta</RouterLink>
        </p>
    </div>
</template>
