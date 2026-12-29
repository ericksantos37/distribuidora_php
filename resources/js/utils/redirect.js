/** Destino depois do login. Só aceita caminhos do próprio site. */
export function returnPath(route) {
    const path = route.query.voltar;

    return typeof path === 'string' && /^\/(?![/\\])/.test(path) ? path : { name: 'account' };
}
