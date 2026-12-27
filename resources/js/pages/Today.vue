<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import QuickAdd from '@/components/QuickAdd.vue';
import TimelineEntry from '@/components/TimelineEntry.vue';
import { formatCurrency } from '@/lib/currency';
import type { AccountOption, BillOption, BreadcrumbItem, ForecastSummary, GoalOption, SharedData, TimelineEvent, TodayView, User } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Plus, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    hasSetup: boolean;
    summary: ForecastSummary;
    today: TodayView;
    accounts: AccountOption[];
    goals: GoalOption[];
    bills: BillOption[];
    budgets: string[];
    upcoming: TimelineEvent[];
}>();

const page = usePage<SharedData>();
const user = page.props.auth.user as User;
const quickAddOpen = ref(false);
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Today', href: '/dashboard' }];

const firstName = computed(() => user.name.split(' ')[0] || 'there');

/**
 * One sentence explaining where the headline number came from.
 */
const explainer = computed(() => {
    if (!props.hasSetup) {
        return 'Add an account to see how much you can safely spend.';
    }

    if (props.summary.next_income_date) {
        return `After setting aside your upcoming bills and planned spending, until your next income ${props.summary.next_income_label?.toLowerCase()}.`;
    }

    return 'After setting aside your upcoming bills and planned spending. Add an income source for a sharper number.';
});

const itemName = ref('');
const itemAmount = ref('');

const affordability = computed(() => {
    const amount = parseFloat(itemAmount.value);

    if (!itemName.value.trim() || !amount || amount <= 0) {
        return null;
    }

    // Checked against what is left after reservations, not the raw balance.
    const remaining = props.summary.available_after_reserved - props.summary.planned_spending - amount;

    return { safe: remaining >= 0, remaining, shortfall: Math.abs(remaining) };
});

const activeGoals = computed(() => props.goals.filter((goal) => goal.target > 0));
</script>

<template>
    <Head title="Today" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex h-full w-full max-w-5xl flex-1 flex-col gap-4 rounded-xl p-6">
            <Card v-if="!hasSetup" class="bg-card">
                <CardContent class="flex flex-col items-center gap-3 py-8 text-center">
                    <p class="text-sm font-semibold">Let's get your first forecast set up.</p>
                    <p class="text-xs text-muted-foreground">It takes a minute, and you can skip anything that doesn't apply to you.</p>
                    <Button as-child size="sm">
                        <Link :href="route('onboarding')">Start quick setup</Link>
                    </Button>
                </CardContent>
            </Card>

            <!-- The one question PeraFlow exists to answer. -->
            <Card class="bg-card">
                <CardHeader class="flex w-full items-start justify-between">
                    <div>
                        <h1 class="text-2xl font-semibold">Good day, {{ firstName }} 👋</h1>
                        <p class="mt-1 text-sm text-muted-foreground">{{ today.date_label }}</p>
                    </div>
                    <Button size="sm" @click="quickAddOpen = true">
                        <Plus /> Quick Add
                    </Button>
                </CardHeader>
                <CardContent class="space-y-6">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Available to spend</p>
                        <p class="mt-1 text-5xl font-bold" :class="summary.on_track ? 'text-primary' : 'text-destructive'">
                            {{ formatCurrency(summary.available_to_spend) }}
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">today</p>
                        <p class="mt-3 max-w-xl text-sm text-muted-foreground">{{ explainer }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="rounded-xl border border-gray-700 p-3">
                            <p class="text-lg font-semibold text-foreground">{{ formatCurrency(summary.available_after_reserved) }}</p>
                            <h2 class="mt-1 text-xs text-muted-foreground">Available after reserved expenses</h2>
                        </div>
                        <div class="rounded-xl border border-gray-700 p-3">
                            <p class="text-lg font-semibold text-yellow-500">{{ formatCurrency(summary.reserved) }}</p>
                            <h2 class="mt-1 text-xs text-muted-foreground">Reserved for upcoming bills</h2>
                        </div>
                        <div class="rounded-xl border border-gray-700 p-3">
                            <p class="text-lg font-semibold text-foreground">{{ formatCurrency(summary.planned_spending) }}</p>
                            <h2 class="mt-1 text-xs text-muted-foreground">Planned spending before next income</h2>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <Card class="bg-card lg:col-span-2">
                    <CardHeader class="mb-0">
                        <p class="text-sm font-semibold">Can I buy this?</p>
                        <p class="mt-1 text-xs text-muted-foreground">Type what you're eyeing and we'll tell you straight.</p>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <Input v-model="itemName" placeholder="Enter name of item here..." class="bg-transparent sm:col-span-2" />
                            <Input v-model="itemAmount" placeholder="0" class="bg-transparent sm:col-span-1" type="number" min="0" />
                        </div>

                        <div
                            v-if="affordability"
                            class="rounded-xl border p-4"
                            :class="affordability.safe ? 'border-primary/30 bg-primary/10' : 'border-destructive/30 bg-destructive/10'"
                        >
                            <p class="flex items-center gap-2 text-sm font-semibold" :class="affordability.safe ? 'text-primary' : 'text-destructive'">
                                <span class="inline-block size-2 rounded-full" :class="affordability.safe ? 'bg-primary' : 'bg-destructive'" />
                                {{ affordability.safe ? 'Safe to buy' : 'Not safe to buy' }}
                            </p>
                            <p class="mt-2 text-sm text-muted-foreground">
                                <template v-if="affordability.safe">
                                    Buying {{ itemName }} still leaves you {{ formatCurrency(affordability.remaining) }} before your next income, and
                                    everything you've reserved stays covered.
                                </template>
                                <template v-else>
                                    Buying {{ itemName }} would leave you {{ formatCurrency(affordability.shortfall) }} short before your next income.
                                    Consider waiting or trimming another expense.
                                </template>
                            </p>
                        </div>

                        <div v-else class="flex w-full flex-col items-center justify-center rounded-xl border p-4 text-center">
                            <Wallet class="text-muted-foreground" />
                            <p class="mt-2 text-sm text-muted-foreground">Notice will show here</p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="bg-card">
                    <CardHeader class="mb-0">
                        <p class="text-sm font-semibold">Happening today</p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ today.date_label }}</p>
                    </CardHeader>
                    <CardContent>
                        <ul class="space-y-3 text-sm">
                            <li v-if="today.events.length === 0" class="text-muted-foreground">Nothing due today.</li>
                            <li
                                v-for="(event, index) in today.events"
                                :key="`${event.name}-${index}`"
                                class="flex items-center justify-between gap-3"
                            >
                                <span class="flex items-center gap-2">
                                    <span
                                        class="size-1.5 rounded-full"
                                        :class="event.direction === 'in' ? 'bg-primary' : 'bg-destructive'"
                                    />
                                    {{ event.name }}
                                </span>
                                <span :class="event.direction === 'in' ? 'text-primary' : 'text-foreground'">
                                    {{ event.direction === 'in' ? '+' : '-' }}{{ formatCurrency(event.amount) }}<span v-if="event.is_estimated" class="ml-1 text-[0.7em] font-normal text-muted-foreground" title="Estimate: this amount can change">est.</span>
                                </span>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>

            <div class="grid grid-cols-1 gap-4" :class="activeGoals.length ? 'lg:grid-cols-3' : ''">
                <Card class="bg-card" :class="activeGoals.length ? 'lg:col-span-2' : ''">
                    <CardHeader class="mb-0 flex w-full items-start justify-between">
                        <div>
                            <p class="text-sm font-semibold">What's coming next</p>
                            <p class="mt-1 text-xs text-muted-foreground">Sorted by how soon it hits</p>
                        </div>
                        <Button as-child variant="ghost" size="sm">
                            <Link :href="route('timeline')">
                                Timeline
                                <ArrowRight />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        <ul class="space-y-3 text-sm">
                            <li v-if="upcoming.length === 0" class="text-muted-foreground">
                                Nothing on the horizon yet. Add income or bills in Settings.
                            </li>
                            <TimelineEntry
                                v-for="(event, index) in upcoming"
                                :key="`${event.type}-${event.name}-${event.date}-${index}`"
                                :event="event"
                            />
                        </ul>
                    </CardContent>
                </Card>

                <Card v-if="activeGoals.length" class="bg-card">
                    <CardHeader class="mb-0">
                        <p class="text-sm font-semibold">Savings goals</p>
                        <p class="mt-1 text-xs text-muted-foreground">What you're putting money aside for</p>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div v-for="goal in activeGoals" :key="goal.id">
                            <div class="flex items-center justify-between text-xs">
                                <span>{{ goal.name }}</span>
                                <span class="text-muted-foreground">
                                    {{ formatCurrency(goal.current) }} / {{ formatCurrency(goal.target) }}
                                </span>
                            </div>
                            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-2 rounded-full bg-primary transition-all" :style="{ width: goal.percent + '%' }" />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <QuickAdd v-model:open="quickAddOpen" :accounts="accounts" :goals="goals" :bills="bills" :budgets="budgets" />
    </AppLayout>
</template>
