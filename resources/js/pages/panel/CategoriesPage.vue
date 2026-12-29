<script setup>
import { nextTick, ref } from 'vue';
import FormField from '../../components/FormField.vue';
import SubmitButton from '../../components/SubmitButton.vue';
import ConfirmButton from '../../components/panel/ConfirmButton.vue';
import LoadState from '../../components/panel/LoadState.vue';
import { useAsync } from '../../composables/useAsync';
import { useAuth } from '../../composables/useAuth';
import { useForm } from '../../composables/useForm';
import * as api from '../../services/adminApi';
import { actionMessage } from '../../utils/errors';

const { isAdmin } = useAuth();
const { data: categories, error, load } = useAsync(api.fetchCategories, null);
const { values, errors, message, submitting, submit } = useForm({ name: '' });
const editing = ref(null);
const deletingId = ref(null);
const deleteError = ref('');

const buttonClass = 'min-h-11 rounded-md border border-ink px-4 font-semibold hover:bg-surface';

async function edit(category) {
    editing.value = category;
    values.name = category.name;
    errors.value = {};
    await nextTick();
    document.getElementById('category-name').focus();
}

function reset() {
    editing.value = null;
    values.name = '';
    errors.value = {};
}

const save = () =>
    submit(async ({ name }) => {
        await (editing.value ? api.updateCategory(editing.value.id, name) : api.createCategory(name));
        reset();
        await load();
    });

async function remove(category) {
    deletingId.value = category.id;
    deleteError.value = '';

    try {
        await api.deleteCategory(category.id);

        if (editing.value?.id === category.id) {
            reset();
        }
    } catch (reason) {
        console.error(reason);
        deleteError.value = actionMessage(reason, 'Esta categoria tem produtos. Mude os produtos de categoria antes de excluir.');
    } finally {
        deletingId.value = null;
        load();
    }
}
</script>

<template>
    <h1 class="text-4xl">Categorias</h1>

    <form class="mt-5 flex max-w-2xl flex-wrap items-start gap-3" novalidate @submit.prevent="save">
        <FormField
            id="category-name"
            v-model="values.name"
            wrapper-class="min-w-56 flex-1"
            :label="editing ? `Novo nome para ${editing.name}` : 'Nova categoria'"
            maxlength="100"
            :error="errors.name"
        />
        <div class="flex gap-3 pt-7">
            <SubmitButton :submitting="submitting">{{ editing ? 'Salvar' : 'Adicionar' }}</SubmitButton>
            <button v-if="editing" type="button" :class="buttonClass" @click="reset">Cancelar</button>
        </div>
    </form>
    <p v-if="message || deleteError" role="alert" class="mt-3 font-medium text-danger">{{ message || deleteError }}</p>

    <LoadState :ready="categories !== null" :error="error" @retry="load">
        <ul class="mt-8 border-t border-line">
            <li v-for="category in categories" :key="category.id" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-b border-line py-3">
                <span class="min-w-0">
                    <span class="block text-lg font-medium wrap-anywhere">{{ category.name }}</span>
                    <span class="text-muted">{{ category.products_count }} {{ category.products_count === 1 ? 'produto' : 'produtos' }}</span>
                </span>
                <span class="flex flex-wrap items-center gap-3">
                    <button type="button" :class="buttonClass" @click="edit(category)">Renomear<span class="sr-only"> {{ category.name }}</span></button>
                    <!-- Só categorias vazias podem ser excluídas -->
                    <ConfirmButton
                        v-if="isAdmin && category.products_count === 0"
                        label="Excluir"
                        :question="`Excluir ${category.name}?`"
                        :busy="deletingId === category.id"
                        @confirm="remove(category)"
                    />
                </span>
            </li>
        </ul>
        <p v-if="!categories.length" class="mt-4">Nenhuma categoria cadastrada.</p>
    </LoadState>
</template>
