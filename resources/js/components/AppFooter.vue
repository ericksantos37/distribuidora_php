<script setup>
import { company } from '../config/company';

const digits = (value) => value.replace(/\D/g, '');
const year = new Date().getFullYear();
</script>

<template>
    <footer class="bg-brand-dark text-white">
        <div class="container-page grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
            <div>
                <p class="font-display text-3xl font-bold">{{ company.name }}</p>
                <address class="mt-3 not-italic">{{ company.address }}</address>
                <p>{{ company.hours }}</p>
            </div>

            <div>
                <h2 class="text-2xl">Contato</h2>
                <ul class="mt-2 [&_a]:inline-block [&_a]:py-1.5 [&_a]:underline-offset-4 [&_a:focus-visible]:outline-white [&_a:hover]:underline">
                    <li><a :href="`tel:+55${digits(company.phone)}`">Telefone: {{ company.phone }}</a></li>
                    <li>
                        <a :href="`https://wa.me/55${digits(company.whatsapp)}`" target="_blank" rel="noopener">
                            WhatsApp: {{ company.whatsapp }}
                        </a>
                    </li>
                    <li><a :href="`mailto:${company.email}`">{{ company.email }}</a></li>
                </ul>
            </div>

            <nav aria-label="Rodapé">
                <h2 class="text-2xl">Navegação</h2>
                <ul class="mt-2 [&_a]:inline-block [&_a]:py-1.5 [&_a]:underline-offset-4 [&_a:focus-visible]:outline-white [&_a:hover]:underline">
                    <li><RouterLink :to="{ name: 'home' }">Home</RouterLink></li>
                    <li><RouterLink :to="{ name: 'catalog' }">Catálogo</RouterLink></li>
                    <li><RouterLink :to="{ name: 'orders' }">Pedidos</RouterLink></li>
                </ul>
            </nav>
        </div>

        <div class="container-page flex flex-wrap justify-between gap-x-8 gap-y-1 border-t border-white/25 py-5 text-sm">
            <p>© {{ year }} {{ company.name }}</p>
            <p>Venda de bebidas alcoólicas proibida para menores de 18 anos.</p>
        </div>
    </footer>
</template>
