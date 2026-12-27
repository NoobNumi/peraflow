<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import SetupRow from '@/components/settings/SetupRow.vue';
import SetupSection from '@/components/settings/SetupSection.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatCurrency } from '@/lib/currency';
import type { BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface GoalRecord {
    id: number;
    name: string;
    target_amount: number | null;
    current_amount: number;
    monthly_contribution: number | null;
    is_active: boolean;
}

defineProps<{
    goals: GoalRecord[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Settings', href: '/settings/accounts' },
    { title: 'Savings goals', href: '/settings/goals' },
];

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    target_amount: '',
    monthly_contribution: '',
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const openEdit = (goal: GoalRecord) => {
    editingId.value = goal.id;
    form.clearErrors();
    form.name = goal.name;
    form.target_amount = goal.target_amount === null ? '' : String(goal.target_amount);
    form.monthly_contribution = goal.monthly_contribution === null ? '' : String(goal.monthly_contribution);
    form.is_active = goal.is_active;
    dialogOpen.value = true;
};

const submit = () => {
    const onSuccess = () => {
        dialogOpen.value = false;
        form.reset();
    };

    if (editingId.value === null) {
        form.post(route('goals.store'), { preserveScroll: true, onSuccess });
    } else {
        form.patch(route('goals.update', editingId.value), { preserveScroll: true, onSuccess });
    }
};

const toggle = (goal: GoalRecord, isActive: boolean) => {
    router.patch(route('goals.update', goal.id), { ...goal, is_active: isActive }, { preserveScroll: true });
};

const remove = (goal: GoalRecord) => {
    router.delete(route('goals.destroy', goal.id), { preserveScroll: true });
};

const describe = (goal: GoalRecord): string => {
    const parts: string[] = [];

    if (goal.target_amount) {
        parts.push(`Target ${formatCurrency(goal.target_amount)}`);
    }

    parts.push(`Saved ${formatCurrency(goal.current_amount)}`);

    return parts.join(' · ');
};
</script>

<template>
    <Head title="Savings goals" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <SetupSection
                title="Savings goals"
                description="Optional. A monthly contribution is treated as reserved money so you don't accidentally spend it."
                add-label="Add goal"
                :is-empty="goals.length === 0"
                empty-message="No savings goals. Your forecast works perfectly well without one."
                @add="openCreate"
            >
                <SetupRow
                    v-for="goal in goals"
                    :key="goal.id"
                    :name="goal.name"
                    :meta="describe(goal)"
                    :amount="goal.monthly_contribution ? formatCurrency(goal.monthly_contribution) : 'No contribution'"
                    :amount-note="goal.monthly_contribution ? 'per month' : null"
                    :active="goal.is_active"
                    @edit="openEdit(goal)"
                    @remove="remove(goal)"
                    @toggle="toggle(goal, $event)"
                />
            </SetupSection>

            <Dialog v-model:open="dialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{{ editingId === null ? 'Add savings goal' : 'Edit savings goal' }}</DialogTitle>
                        <DialogDescription>
                            Record money moved into a goal with Quick Add. Progress updates from what you actually save.
                        </DialogDescription>
                    </DialogHeader>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid gap-2">
                            <Label for="goal-name">Name</Label>
                            <Input id="goal-name" v-model="form.name" placeholder="Emergency fund" required />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="goal-target">Target amount</Label>
                                <Input id="goal-target" v-model="form.target_amount" type="number" step="0.01" placeholder="20000" />
                                <InputError :message="form.errors.target_amount" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="goal-monthly">Monthly contribution</Label>
                                <Input id="goal-monthly" v-model="form.monthly_contribution" type="number" step="0.01" placeholder="5000" />
                                <InputError :message="form.errors.monthly_contribution" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox id="goal-active" v-model:checked="form.is_active" />
                            <Label for="goal-active" class="font-normal">Reserve the contribution in my forecast</Label>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="ghost" @click="dialogOpen = false">Cancel</Button>
                            <Button type="submit" :disabled="form.processing">
                                {{ editingId === null ? 'Add goal' : 'Save changes' }}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </SettingsLayout>
    </AppLayout>
</template>
