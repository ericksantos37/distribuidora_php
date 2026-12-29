<template>
    <div class="container-page py-20">
        <h1 class="text-5xl">Página não encontrada</h1>
        <p class="mt-4 text-lg">O endereço que você abriu não existe.</p>
        <RouterLink
            :to="{ name: 'home' }"
            class="mt-6 inline-flex min-h-11 items-center rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-dark"
        >
            Voltar para a home
        </RouterLink>
    </div>
</template>
