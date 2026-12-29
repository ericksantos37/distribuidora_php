import { watch } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import AccountPage from '../pages/AccountPage.vue';
import CartPage from '../pages/CartPage.vue';
import CatalogPage from '../pages/CatalogPage.vue';
import HomePage from '../pages/HomePage.vue';
import LoginPage from '../pages/LoginPage.vue';
import NotFoundPage from '../pages/NotFoundPage.vue';
import OrderPage from '../pages/OrderPage.vue';
import OrdersPage from '../pages/OrdersPage.vue';
import ProductPage from '../pages/ProductPage.vue';
import RegisterPage from '../pages/RegisterPage.vue';
import { useAuth } from '../composables/useAuth';
import { token } from '../services/session';
import { setPageTitle } from '../utils/title';

const routes = [
    { path: '/', name: 'home', component: HomePage, meta: { title: 'Home' } },
    { path: '/catalogo', name: 'catalog', component: CatalogPage, meta: { title: 'Catálogo' } },
    { path: '/produtos/:slug', name: 'product', component: ProductPage, props: true, meta: { title: 'Produto' } },
    { path: '/pedidos', name: 'orders', component: OrdersPage, meta: { title: 'Meus pedidos', requiresAuth: true } },
    { path: '/pedidos/:id(\\d+)', name: 'order', component: OrderPage, props: true, meta: { title: 'Pedido', requiresAuth: true } },
    { path: '/carrinho', name: 'cart', component: CartPage, meta: { title: 'Carrinho' } },
    { path: '/login', name: 'login', component: LoginPage, meta: { title: 'Entrar', guestOnly: true } },
    { path: '/registro', name: 'register', component: RegisterPage, meta: { title: 'Criar conta', guestOnly: true } },
    { path: '/conta', name: 'account', component: AccountPage, meta: { title: 'Minha conta', requiresAuth: true } },
    { path: '/escolher', name: 'choose', component: () => import('../pages/ChoosePage.vue'), meta: { title: 'Para onde você quer ir?', requiresAuth: true, staffOnly: true } },
    {
        // Carregado só quando alguém abre o painel; clientes não baixam este código.
        path: '/painel',
        component: () => import('../pages/panel/PanelLayout.vue'),
        meta: { requiresAuth: true, staffOnly: true, panel: true },
        children: [
            { path: '', name: 'panel', redirect: { name: 'panel-products' } },
            { path: 'produtos', name: 'panel-products', component: () => import('../pages/panel/ProductsPage.vue'), meta: { title: 'Produtos, painel' } },
            { path: 'produtos/novo', name: 'panel-product-new', component: () => import('../pages/panel/ProductFormPage.vue'), meta: { title: 'Novo produto, painel' } },
            { path: 'produtos/:id(\\d+)', name: 'panel-product', component: () => import('../pages/panel/ProductFormPage.vue'), props: true, meta: { title: 'Editar produto, painel' } },
            { path: 'categorias', name: 'panel-categories', component: () => import('../pages/panel/CategoriesPage.vue'), meta: { title: 'Categorias, painel' } },
            { path: 'pedidos', name: 'panel-orders', component: () => import('../pages/panel/OrdersPage.vue'), meta: { title: 'Pedidos, painel' } },
            { path: 'usuarios', name: 'panel-users', component: () => import('../pages/panel/UsersPage.vue'), meta: { title: 'Usuários, painel', adminOnly: true } },
        ],
    },
    { path: '/:path(.*)*', name: 'not-found', component: NotFoundPage, meta: { title: 'Página não encontrada' } },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: (to, from, savedPosition) => savedPosition ?? (to.path === from.path && to.query.pagina === from.query.pagina ? false : { top: 0 }),
});

const loginFor = (route) => ({ name: 'login', query: { voltar: route.fullPath } });

router.beforeEach(async (to) => {
    if (to.meta.requiresAuth && !token.value) {
        return loginFor(to);
    }

    // O backend também confere; aqui é só para não mostrar uma tela que não vai funcionar.
    if (to.meta.staffOnly) {
        const { user, isStaff, isAdmin, loadUser } = useAuth();

        if (!user.value) {
            try {
                await loadUser();
            } catch (error) {
                console.error(error);

                return token.value ? { name: 'home' } : loginFor(to);
            }
        }

        if (!isStaff.value || (to.meta.adminOnly && !isAdmin.value)) {
            return { name: 'home' };
        }
    }

    if (to.meta.guestOnly && token.value) {
        return { name: 'account' };
    }
});

// A sessão terminou com a pessoa em uma tela que exige login.
watch(token, (value) => {
    const route = router.currentRoute.value;

    if (!value && route.meta.requiresAuth) {
        router.push(loginFor(route));
    }
});

router.afterEach((to, from) => {
    if (to.path !== from.path) {
        setPageTitle(to.name === 'home' ? '' : to.meta.title);
    }
});

export default router;
