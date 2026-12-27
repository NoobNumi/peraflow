<script setup lang="ts">
import { formatCurrency } from '@/lib/currency';
import type { TimelineEvent } from '@/types';
import { computed } from 'vue';

const props = defineProps<{
    event: TimelineEvent;
    showBalance?: boolean;
}>();

/**
 * Colour carries urgency, not category: income is good news, a bill landing
 * today is worth noticing, and anything further out is quieter.
 */
const tone = computed(() => {
    if (props.event.direction === 'in') {
        return 'text-primary';
    }

    if (!props.event.period_label && (props.event.date_label === 'Today' || props.event.date_label === 'Tomorrow')) {
        return 'text-destructive';
    }

    return props.event.before_next_income ? 'text-yellow-500' : 'text-muted-foreground';
});

const dot = computed(() => tone.value.replace('text-', 'bg-'));

const kindLabel = computed(
    () =>
        ({
            income: 'Income',
            bill: 'Bill',
            budget: 'Budget',
            savings: 'Savings',
        })[props.event.type],
);
</script>

<template>
    <li class="flex items-center justify-between gap-3">
        <span class="flex min-w-0 items-center gap-2">
            <span class="size-1.5 shrink-0 rounded-full" :class="dot" />
            <span class="min-w-0">
                <span class="block truncate">{{ event.name }}</span>
                <span class="block text-xs" :class="tone">
                    {{ event.period_label ?? event.date_label }} · {{ kindLabel }}
                </span>
            </span>
        </span>
        <span class="shrink-0 text-right">
            <span :class="event.direction === 'in' ? 'text-primary' : 'text-foreground'">
                {{ event.direction === 'in' ? '+' : '-' }}{{ formatCurrency(event.amount) }}<span v-if="event.is_estimated" class="ml-1 text-[0.7em] font-normal text-muted-foreground" title="Estimate: this amount can change">est.</span>
            </span>
            <span v-if="showBalance" class="block text-xs" :class="event.running_balance >= 0 ? 'text-muted-foreground' : 'text-destructive'">
                {{ formatCurrency(event.running_balance) }} left
            </span>
        </span>
    </li>
</template>
