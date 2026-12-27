<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Financial setup comes first: these edit the exact records the forecast reads,
 * so this is where the product actually gets configured.
 */
const groups: Array<{ label: string; items: NavItem[] }> = [
    {
        label: 'Financial setup',
        items: [
            { title: 'Accounts & balances', href: '/settings/accounts' },
            { title: 'Income', href: '/settings/income' },
            { title: 'Bills & recurring expenses', href: '/settings/bills' },
            { title: 'Spending budget', href: '/settings/budgets' },
            { title: 'Savings goals', href: '/settings/goals' },
        ],
    },
    {
        label: 'Preferences',
        items: [
            { title: 'Currency & reminders', href: '/settings/preferences' },
            { title: 'Appearance', href: '/settings/appearance' },
        ],
    },
    {
        label: 'Account',
        items: [
            { title: 'Profile', href: '/settings/profile' },
            { title: 'Password', href: '/settings/password' },
        ],
    },
];

const page = usePage();
const currentPath = computed(() => page.url.split('?')[0]);
</script>

<template>
    <div class="px-4 py-6">
        <Heading title="Settings" description="Your financial setup and preferences. Changes here update your forecast right away." />

        <div class="flex flex-col space-y-8 md:space-y-0 lg:flex-row lg:space-x-12 lg:space-y-0">
            <aside class="w-full max-w-xl lg:w-60">
                <nav class="flex flex-col gap-6">
                    <div v-for="group in groups" :key="group.label" class="flex flex-col gap-1">
                        <p class="px-3 pb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground">
                            {{ group.label }}
                        </p>
                        <Button
                            v-for="item in group.items"
                            :key="item.href"
                            variant="ghost"
                            :class="['w-full justify-start', { 'bg-muted': currentPath === item.href }]"
                            as-child
                        >
                            <Link :href="item.href">
                                {{ item.title }}
                            </Link>
                        </Button>
                    </div>
                </nav>
            </aside>

            <Separator class="my-6 md:hidden" />

            <div class="flex-1">
                <section class="max-w-2xl space-y-8">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
