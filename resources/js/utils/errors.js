/** Texto de erro para ações rápidas do painel. */
export function actionMessage(error, conflict) {
    if (error.status === 409) {
        return conflict;
    }

    if (error.status === 403) {
        return 'Sua conta não tem permissão para esta ação.';
    }

    return Object.values(error.errors ?? {})[0] ?? 'Não foi possível concluir. Verifique sua conexão e tente de novo.';
}
