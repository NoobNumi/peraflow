<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import TimelineEntry from '@/components/TimelineEntry.vue';
import { formatCurrency } from '@/lib/currency';
import type { BreadcrumbItem, ForecastSummary, TimelineEvent } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    hasSetup: boolean;
    openingBalance: number;
    summary: ForecastSummary;
    events: TimelineEvent[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Timeline', href: '/timeline' }];

/**
 * Group by day so the timeline reads as a calendar of money movements rather
 * than a ledger.
 */
const days = computed(() => {
    const grouped = new Map<string, { label: string; relative: string; events: TimelineEvent[]; balance: number }>();

    for (const event of props.events) {
        let day = grouped.get(event.date);

        if (!day) {
            day = { label: event.day_label, relative: event.date_label, events: [], balance: event.running_balance };
            grouped.set(event.date, day);
        }

        day.events.push(event);
        day.balance = event.running_balance;
    }

    return [...grouped.values()];
});

const lowestPoint = computed(() => {
    if (!props.events.length) {
        return null;
    }

    return props.events.reduce((lowest, event) => (event.running_balance < lowest.running_balance ? event : lowest));
});
</script>

<template>
    <Head title="Timeline" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-4 rounded-xl p-6">
            <Card class="bg-card">
                <CardHeader class="mb-0">
                    <h1 class="text-xl font-semibold">Timeline</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Everything your setup expects over the next 90 days, and the balance each event leaves behind.
                    </p>
                </CardHeader>
                <CardContent class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-gray-700 p-3">
                        <p class="text-lg font-semibold text-foreground">{{ formatCurrency(openingBalance) }}</p>
                        <h2 class="mt-1 text-xs text-muted-foreground">Money you have now</h2>
                    </div>
                    <div class="rounded-xl border border-gray-700 p-3">
                        <p class="text-lg font-semibold text-primary">{{ formatCurrency(summary.expected_income) }}</p>
                        <h2 class="mt-1 text-xs text-muted-foreground">Coming in before {{ summary.cycle_end_label }}</h2>
                    </div>
                    <div class="rounded-xl border border-gray-700 p-3">
                        <p
                            class="text-lg font-semibold"
                            :class="(lowestPoint?.running_balance ?? 0) >= 0 ? 'text-foreground' : 'text-destructive'"
                        >
                            {{ formatCurrency(lowestPoint?.running_balance ?? openingBalance) }}
                        </p>
                        <h2 class="mt-1 text-xs text-muted-foreground">
                            Lowest point<template v-if="lowestPoint"> · {{ lowestPoint.day_label }}</template>
                        </h2>
                    </div>
                </CardContent>
            </Card>

            <Card v-if="!events.length" class="bg-card">
                <CardContent class="flex flex-col items-center gap-3 py-10 text-center">
                    <p class="text-sm font-semibold">Nothing scheduled yet.</p>
                    <p class="max-w-sm text-xs text-muted-foreground">
                        Your timeline is built from your income, bills, budgets and goals. Add whichever of those apply to you.
                    </p>
                    <Button as-child size="sm">
                        <Link :href="route('income.index')">Open financial setup</Link>
                    </Button>
                </CardContent>
            </Card>

            <Card v-for="day in days" :key="day.label" class="bg-card">
                <CardHeader class="mb-0 flex w-full items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold">{{ day.label }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ day.relative }}</p>
                    </div>
                    <span
                        class="rounded-full px-2 py-0.5 text-xs font-medium"
                        :class="day.balance >= 0 ? 'bg-primary/10 text-primary' : 'bg-destructive/10 text-destructive'"
                    >
                        {{ formatCurrency(day.balance) }} left
                    </span>
                </CardHeader>
                <CardContent>
                    <ul class="space-y-3 text-sm">
                        <TimelineEntry
                            v-for="(event, index) in day.events"
                            :key="`${event.type}-${event.name}-${index}`"
                            :event="event"
                        />
                    </ul>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
