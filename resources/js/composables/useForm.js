import { nextTick, reactive, ref } from 'vue';

/** Controla os valores, os erros de cada campo e o envio de um formulário. */
export function useForm(initialValues, failureMessage = 'Não foi possível concluir. Verifique sua conexão e tente de novo.') {
    const values = reactive({ ...initialValues });
    const errors = ref({});
    const message = ref('');
    const submitting = ref(false);

    async function submit(action) {
        if (submitting.value) {
            return;
        }

        submitting.value = true;
        errors.value = {};
        message.value = '';

        try {
            await action({ ...values });
        } catch (error) {
            if (error.status === 422) {
                errors.value = error.errors;
                await nextTick();
                document.querySelector('form [aria-invalid="true"]')?.focus();
            } else if (error.status === 429) {
                message.value = 'Muitas tentativas. Aguarde um minuto e tente de novo.';
            } else {
                console.error(error);
                message.value = failureMessage;
            }
        } finally {
            submitting.value = false;
        }
    }

    return { values, errors, message, submitting, submit };
}
