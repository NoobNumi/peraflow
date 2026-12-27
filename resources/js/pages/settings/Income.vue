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

interface IncomeRecord {
    id: number;
    name: string;
    type: string;
    amount: number | null;
    frequency: string | null;
    expected_timing: string | null;
    is_variable: boolean;
    is_active: boolean;
}

const props = defineProps<{
    incomeSources: IncomeRecord[];
    types: string[];
    frequencies: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Settings', href: '/settings/accounts' },
    { title: 'Income', href: '/settings/income' },
];

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    type: props.types[0] ?? 'Salary',
    amount: '',
    frequency: props.frequencies[0] ?? 'Monthly',
    expected_timing: '',
    is_variable: false,
    is_active: true,
});

/** Placeholder that matches the shape the forecast can read back. */
const timingHint = (frequency: string): string =>
    ({
        Weekly: 'Every Friday',
        'Every 2 weeks': 'Every 2 weeks from 2026-09-11',
        'Twice a month': 'Every month on day 15 and day 30',
        Monthly: 'Every month on day 30',
    })[frequency] ?? 'Whenever it arrives';

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const openEdit = (income: IncomeRecord) => {
    editingId.value = income.id;
    form.clearErrors();
    form.name = income.name;
    form.type = income.type;
    form.amount = income.amount === null ? '' : String(income.amount);
    form.frequency = income.frequency ?? 'Monthly';
    form.expected_timing = income.expected_timing ?? '';
    form.is_variable = income.is_variable;
    form.is_active = income.is_active;
    dialogOpen.value = true;
};

const submit = () => {
    const onSuccess = () => {
        dialogOpen.value = false;
        form.reset();
    };

    if (editingId.value === null) {
        form.post(route('income.store'), { preserveScroll: true, onSuccess });
    } else {
        form.patch(route('income.update', editingId.value), { preserveScroll: true, onSuccess });
    }
};

/** Toggling sends the whole record back, since update replaces every field. */
const toggle = (income: IncomeRecord, isActive: boolean) => {
    router.patch(
        route('income.update', income.id),
        { ...income, is_active: isActive },
        { preserveScroll: true },
    );
};

const remove = (income: IncomeRecord) => {
    router.delete(route('income.destroy', income.id), { preserveScroll: true });
};

const describe = (income: IncomeRecord): string =>
    [income.type, income.frequency, income.expected_timing].filter(Boolean).join(' · ');
</script>

<template>
    <Head title="Income" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <SetupSection
                title="Income"
                description="Where your money comes from. PeraFlow only needs to know roughly when it arrives and roughly how much."
                add-label="Add income"
                :is-empty="incomeSources.length === 0"
                empty-message="No income sources yet. Add one so PeraFlow knows when your next money arrives."
                @add="openCreate"
            >
                <SetupRow
                    v-for="income in incomeSources"
                    :key="income.id"
                    :name="income.name"
                    :meta="describe(income)"
                    :amount="income.amount === null ? 'Variable' : formatCurrency(income.amount)"
                    :amount-note="income.is_variable && income.amount !== null ? 'estimated' : null"
                    :active="income.is_active"
                    @edit="openEdit(income)"
                    @remove="remove(income)"
                    @toggle="toggle(income, $event)"
                />
            </SetupSection>

            <Dialog v-model:open="dialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{{ editingId === null ? 'Add income' : 'Edit income' }}</DialogTitle>
                        <DialogDescription>Anything you turn off stops appearing in future forecasts.</DialogDescription>
                    </DialogHeader>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid gap-2">
                            <Label for="income-name">Name</Label>
                            <Input id="income-name" v-model="form.name" placeholder="Full-time job" required />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="income-amount">Amount</Label>
                                <Input id="income-amount" v-model="form.amount" type="number" step="0.01" placeholder="27500" />
                                <InputError :message="form.errors.amount" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="income-type">Type</Label>
                                <Select v-model="form.type">
                                    <SelectTrigger id="income-type" class="w-full">
                                        <SelectValue placeholder="Select a type" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="type in types" :key="type" :value="type">{{ type }}</SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="form.errors.type" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="income-frequency">How often</Label>
                            <Select v-model="form.frequency">
                                <SelectTrigger id="income-frequency" class="w-full">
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

                        <div class="grid gap-2">
                            <Label for="income-timing">When you expect it</Label>
                            <Input id="income-timing" v-model="form.expected_timing" :placeholder="timingHint(form.frequency)" />
                            <p class="text-xs text-muted-foreground">
                                A day of the month or a weekday is enough — for example "{{ timingHint(form.frequency) }}".
                            </p>
                            <InputError :message="form.errors.expected_timing" />
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox id="income-variable" v-model:checked="form.is_variable" />
                            <Label for="income-variable" class="font-normal">The amount varies — treat it as an estimate</Label>
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox id="income-active" v-model:checked="form.is_active" />
                            <Label for="income-active" class="font-normal">Include in my forecast</Label>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="ghost" @click="dialogOpen = false">Cancel</Button>
                            <Button type="submit" :disabled="form.processing">
                                {{ editingId === null ? 'Add income' : 'Save changes' }}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </SettingsLayout>
    </AppLayout>
</template>
