<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import QuickAdd from '@/components/QuickAdd.vue';
import { formatCurrency } from '@/lib/currency';
import type { AccountOption, BillOption, BreadcrumbItem, GoalOption } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface ActivityEntry {
    id: number;
    type: 'income' | 'expense' | 'transfer' | 'savings';
    description: string;
    amount: number;
    category: string | null;
    account: string | null;
    occurred_on: string;
    day_label: string;
    metadata: Record<string, unknown> | null;
}

interface Paginated<T> {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    transactions: Paginated<ActivityEntry>;
    accounts: AccountOption[];
    goals: GoalOption[];
    bills: BillOption[];
    budgets: string[];
}>();

const quickAddOpen = ref(false);
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Activity', href: '/activity' }];

/**
 * Group by day so a week of entries reads at a glance.
 */
const days = computed(() => {
    const grouped = new Map<string, { label: string; entries: ActivityEntry[] }>();

    for (const entry of props.transactions.data) {
        let day = grouped.get(entry.occurred_on);

        if (!day) {
            day = { label: entry.day_label, entries: [] };
            grouped.set(entry.occurred_on, day);
        }

        day.entries.push(entry);
    }

    return [...grouped.values()];
});

const sign = (type: ActivityEntry['type']) => (type === 'income' ? '+' : type === 'transfer' ? '' : '-');

const tone = (type: ActivityEntry['type']) =>
    type === 'income' ? 'text-primary' : type === 'transfer' ? 'text-muted-foreground' : 'text-foreground';

const remove = (entry: ActivityEntry) => {
    router.delete(route('transactions.destroy', entry.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Activity" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-4 rounded-xl p-6">
            <Card class="bg-card">
                <CardHeader class="mb-0 flex w-full items-start justify-between">
                    <div>
                        <h1 class="text-xl font-semibold">Activity</h1>
                        <p class="mt-1 text-sm text-muted-foreground">What has actually happened, newest first.</p>
                    </div>
                    <Button size="sm" @click="quickAddOpen = true">
                        <Plus /> Quick Add
                    </Button>
                </CardHeader>
            </Card>

            <Card v-if="!transactions.data.length" class="bg-card">
                <CardContent class="flex flex-col items-center gap-3 py-10 text-center">
                    <p class="text-sm font-semibold">Nothing recorded yet.</p>
                    <p class="max-w-sm text-xs text-muted-foreground">
                        Use Quick Add whenever money moves — received, spent, a bill paid, or a transfer between your accounts.
                    </p>
                    <Button size="sm" @click="quickAddOpen = true">
                        <Plus /> Record something
                    </Button>
                </CardContent>
            </Card>

            <Card v-for="day in days" :key="day.label" class="bg-card">
                <CardHeader class="mb-0">
                    <p class="text-sm font-semibold">{{ day.label }}</p>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3 text-sm">
                        <li v-for="entry in day.entries" :key="entry.id" class="group flex items-center justify-between gap-3">
                            <span class="flex min-w-0 items-center gap-2">
                                <span
                                    class="size-1.5 shrink-0 rounded-full"
                                    :class="entry.type === 'income' ? 'bg-primary' : entry.type === 'transfer' ? 'bg-muted-foreground' : 'bg-destructive'"
                                />
                                <span class="min-w-0">
                                    <span class="block truncate">{{ entry.description }}</span>
                                    <span class="block text-xs capitalize text-muted-foreground">
                                        {{ entry.type }}<template v-if="entry.category"> · {{ entry.category }}</template>
                                        <template v-if="entry.account"> · {{ entry.account }}</template>
                                        <template v-if="entry.metadata?.bill_name"> · {{ entry.metadata.bill_name }} bill</template>
                                    </span>
                                </span>
                            </span>
                            <span class="flex shrink-0 items-center gap-1">
                                <span :class="tone(entry.type)">{{ sign(entry.type) }}{{ formatCurrency(entry.amount) }}</span>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-7 opacity-0 transition-opacity group-hover:opacity-100 focus-visible:opacity-100"
                                    :aria-label="`Delete ${entry.description}`"
                                    @click="remove(entry)"
                                >
                                    <Trash2 class="size-3.5 text-muted-foreground" />
                                </Button>
                            </span>
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <div v-if="transactions.links.length > 3" class="flex flex-wrap items-center justify-center gap-1">
                <template v-for="link in transactions.links" :key="link.label">
                    <Button v-if="link.url" :variant="link.active ? 'secondary' : 'ghost'" size="sm" as-child>
                        <Link :href="link.url" preserve-scroll>
                            <span v-html="link.label" />
                        </Link>
                    </Button>
                    <Button v-else variant="ghost" size="sm" disabled>
                        <span v-html="link.label" />
                    </Button>
                </template>
            </div>
        </div>

        <QuickAdd v-model:open="quickAddOpen" :accounts="accounts" :goals="goals" :bills="bills" :budgets="budgets" />
    </AppLayout>
</template>
