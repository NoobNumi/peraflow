<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useAppearance } from '@/composables/useAppearance';
import { Switch } from '@/components/ui/switch'
import { ArrowRight, Image } from 'lucide-vue-next'

const { appearance, updateAppearance } = useAppearance();

function toggleAppearance(checked: boolean) {
    updateAppearance(checked ? 'dark' : 'light');
}

console.log('Appearance:', appearance.value);

</script>

<template>

    <Head title="Welcome">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    <div
        class="flex min-h-screen flex-col items-center bg-[#FDFDFC] pb-6 px-6 text-[#1b1b18] dark:bg-[#090E12] lg:justify-center lg:px-0 lg:pb-8">
        <header class="not-has-[nav]:hidden mb-6 w-full sticky top-0 text-sm bg-[#0A0E13] z-10 p-2">
            <nav class="flex items-center justify-between gap-4 lg:max-w-4xl mx-auto max-w-[335px] ">
                <ul class="flex items-center flex-row gap-2">
                    <li>
                        <a href="#"
                            class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-xl text-[15px] font-semibold tracking-tight text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]">
                            PeraFlow
                        </a>
                    </li>
                    <li>
                        <a href="#features"
                            class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]">
                            Features
                        </a>
                    </li>
                    <li>
                        <a href="#about"
                            class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]">
                            About
                        </a>
                    </li>
                </ul>
                <div class="flex items-center gap-2">
                    <Switch :model-value="appearance === 'dark'" @update:model-value="toggleAppearance" />
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')"
                        class="inline-block rounded-sm border border-[#19140035] px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#1915014a] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b]">
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link :href="route('login')"
                            class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]">
                            Log in
                        </Link>
                        <Link :href="route('register')"
                            class="bg-primary inline-block rounded-sm px-5 py-1.5 text-sm font-medium leading-normal text-[#1b1b18] transition hover:bg-primary/90 dark:bg-primary dark:hover:bg-primary/90">
                            Get started
                        </Link>
                    </template>
                </div>
            </nav>
        </header>
        <div
            class="duration-750 starting:opacity-0 flex w-full items-center justify-center opacity-100 transition-opacity lg:grow">
            <div class=" pointer-events-none absolute inset-0 opacity-60 h-100vh"></div>
            <main
                class="flex w-full max-w-[335px] flex-col-reverse overflow-hidden rounded-lg lg:max-w-4xl lg:flex-row dark:text-[#EDEDEC] text-[#1b1b18]">

                <section id="hero" class="flex w-full flex-col gap-6 rounded-lg text-center">

                    <div class="grid-lines  pointer-events-none inset-0 opacity-60 absolute z-0"></div>

                    <h1
                        class="mx-auto mt-7 max-w-3xl text-4xl leading-[1.08] font-semibold sm:text-5xl lg:text-6xl z-10">
                        Your money, mapped to payday.
                    </h1>

                    <p class="mx-auto mt-6 max-w-2xl text-base text-muted-foreground sm:text-lg z-10">PeraFlow shows
                        what you can spend today, what needs to be reserved, and what's actually safe to use before your
                        next paycheck.</p>


                    <Link :href="route('register')"
                        class="z-10 inline-flex bg-primary w-auto mx-auto rounded-sm px-5 py-1.5 text-sm font-medium leading-normal text-[#1b1b18] transition hover:bg-primary/90 dark:bg-primary dark:hover:bg-primary/90">
                        Get started
                        <ArrowRight class="ml-2 h-4 w-4" />
                    </Link>


                    <img class="mx-auto mt-6 z-10 border border-slate-700 rounded-xl border-1" src="/header-img.png" />
                </section>

                <section class="problem">

                </section>

                <section id="features">

                </section>
                <section id="about">
                </section>
            </main>
        </div>
        <div class="h-14.5 hidden lg:block"></div>
    </div>
</template>
<style scoped>
.grid-lines {
    background-image: linear-gradient(to right, #ffffff14 1px, transparent 1px), linear-gradient(to bottom, #ffffff14 1px, transparent 1px);
    background-size: 64px 64px;
    height: 100%;
}
</style>