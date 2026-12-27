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
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatCurrency } from '@/lib/currency';
import type { BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface BudgetRecord {
    id: number;
    name: string;
    amount: number | null;
    frequency: string | null;
    is_active: boolean;
}

const props = defineProps<{
    budgets: BudgetRecord[];
    frequencies: string[];
    suggestions: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Settings', href: '/settings/accounts' },
    { title: 'Spending budget', href: '/settings/budgets' },
];

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    amount: '',
    frequency: props.frequencies[0] ?? 'Weekly',
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const openEdit = (budget: BudgetRecord) => {
    editingId.value = budget.id;
    form.clearErrors();
    form.name = budget.name;
    form.amount = budget.amount === null ? '' : String(budget.amount);
    form.frequency = budget.frequency ?? 'Weekly';
    form.is_active = budget.is_active;
    dialogOpen.value = true;
};

const submit = () => {
    const onSuccess = () => {
        dialogOpen.value = false;
        form.reset();
    };

    if (editingId.value === null) {
        form.post(route('budgets.store'), { preserveScroll: true, onSuccess });
    } else {
        form.patch(route('budgets.update', editingId.value), { preserveScroll: true, onSuccess });
    }
};

const toggle = (budget: BudgetRecord, isActive: boolean) => {
    router.patch(route('budgets.update', budget.id), { ...budget, is_active: isActive }, { preserveScroll: true });
};

const remove = (budget: BudgetRecord) => {
    router.delete(route('budgets.destroy', budget.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Spending budget" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <SetupSection
                title="Spending budget"
                description="Optional. Recurring spending you want planned for — call it whatever fits your life."
                add-label="Add spending budget"
                :is-empty="budgets.length === 0"
                empty-message="No spending budgets. This section is entirely optional — your forecast works fine without one."
                @add="openCreate"
            >
                <SetupRow
                    v-for="budget in budgets"
                    :key="budget.id"
                    :name="budget.name"
                    :meta="budget.frequency"
                    :amount="budget.amount === null ? 'Not set' : formatCurrency(budget.amount)"
                    :active="budget.is_active"
                    @edit="openEdit(budget)"
                    @remove="remove(budget)"
                    @toggle="toggle(budget, $event)"
                />
            </SetupSection>

            <Dialog v-model:open="dialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{{ editingId === null ? 'Add spending budget' : 'Edit spending budget' }}</DialogTitle>
                        <DialogDescription>Groceries, transport, eating out — or anything else you spend on regularly.</DialogDescription>
                    </DialogHeader>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid gap-2">
                            <Label for="budget-name">Name</Label>
                            <Input id="budget-name" v-model="form.name" placeholder="Groceries" required />
                            <div class="flex flex-wrap gap-2 pt-1">
                                <Button
                                    v-for="suggestion in suggestions"
                                    :key="suggestion"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="form.name = suggestion"
                                >
                                    {{ suggestion }}
                                </Button>
                            </div>
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="budget-amount">Amount</Label>
                                <Input id="budget-amount" v-model="form.amount" type="number" step="0.01" placeholder="3200" required />
                                <InputError :message="form.errors.amount" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="budget-frequency">How often</Label>
                                <Select v-model="form.frequency">
                                    <SelectTrigger id="budget-frequency" class="w-full">
                                        <SelectValue placeholder="Select a frequency" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="frequency in frequencies" :key="frequency" :value="frequency">
                                            {{ frequency }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="form.errors.frequency" />
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox id="budget-active" v-model:checked="form.is_active" />
                            <Label for="budget-active" class="font-normal">Include in my forecast</Label>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="ghost" @click="dialogOpen = false">Cancel</Button>
                            <Button type="submit" :disabled="form.processing">
                                {{ editingId === null ? 'Add budget' : 'Save changes' }}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </SettingsLayout>
    </AppLayout>
</template>
