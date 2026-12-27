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

interface BillRecord {
    id: number;
    name: string;
    category: string;
    description: string | null;
    amount: number | null;
    due_rule: string | null;
    is_variable: boolean;
    is_active: boolean;
}

const props = defineProps<{
    bills: BillRecord[];
    categories: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Settings', href: '/settings/accounts' },
    { title: 'Bills & recurring expenses', href: '/settings/bills' },
];

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    category: props.categories[0] ?? 'Other',
    description: '',
    amount: '',
    due_rule: '',
    is_variable: false,
    is_active: true,
});

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const openEdit = (bill: BillRecord) => {
    editingId.value = bill.id;
    form.clearErrors();
    form.name = bill.name;
    form.category = bill.category;
    form.description = bill.description ?? '';
    form.amount = bill.amount === null ? '' : String(bill.amount);
    form.due_rule = bill.due_rule ?? '';
    form.is_variable = bill.is_variable;
    form.is_active = bill.is_active;
    dialogOpen.value = true;
};

const submit = () => {
    const onSuccess = () => {
        dialogOpen.value = false;
        form.reset();
    };

    if (editingId.value === null) {
        form.post(route('bills.store'), { preserveScroll: true, onSuccess });
    } else {
        form.patch(route('bills.update', editingId.value), { preserveScroll: true, onSuccess });
    }
};

/** A disabled bill stops being reserved for, without losing the record. */
const toggle = (bill: BillRecord, isActive: boolean) => {
    router.patch(route('bills.update', bill.id), { ...bill, is_active: isActive }, { preserveScroll: true });
};

const remove = (bill: BillRecord) => {
    router.delete(route('bills.destroy', bill.id), { preserveScroll: true });
};

const describe = (bill: BillRecord): string => [bill.due_rule, bill.description].filter(Boolean).join(' · ');
</script>

<template>
    <Head title="Bills & recurring expenses" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <SetupSection
                title="Bills & recurring expenses"
                description="Money that is already spoken for. These are reserved before anything is called safe to spend."
                add-label="Add bill"
                :is-empty="bills.length === 0"
                empty-message="No bills yet. Add only the ones you actually pay — nothing is assumed."
                @add="openCreate"
            >
                <SetupRow
                    v-for="bill in bills"
                    :key="bill.id"
                    :name="bill.name"
                    :meta="describe(bill)"
                    :amount="bill.amount === null ? 'Not set' : formatCurrency(bill.amount)"
                    :amount-note="bill.is_variable ? 'estimated' : null"
                    :active="bill.is_active"
                    @edit="openEdit(bill)"
                    @remove="remove(bill)"
                    @toggle="toggle(bill, $event)"
                />
            </SetupSection>

            <Dialog v-model:open="dialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{{ editingId === null ? 'Add bill' : 'Edit bill' }}</DialogTitle>
                        <DialogDescription>Turning a bill off stops it from being reserved in future forecasts.</DialogDescription>
                    </DialogHeader>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid gap-2">
                            <Label for="bill-name">Name</Label>
                            <Input id="bill-name" v-model="form.name" placeholder="Internet" required />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="bill-amount">Amount</Label>
                                <Input id="bill-amount" v-model="form.amount" type="number" step="0.01" placeholder="1299" />
                                <InputError :message="form.errors.amount" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="bill-category">Category</Label>
                                <Select v-model="form.category">
                                    <SelectTrigger id="bill-category" class="w-full">
                                        <SelectValue placeholder="Select a category" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="category in categories" :key="category" :value="category">
                                            {{ category }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="form.errors.category" />
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="bill-due">When it's due</Label>
                            <Input id="bill-due" v-model="form.due_rule" placeholder="Every month on the 3rd" />
                            <p class="text-xs text-muted-foreground">A day of the month or a weekday is enough.</p>
                            <InputError :message="form.errors.due_rule" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="bill-description">Note (optional)</Label>
                            <Input id="bill-description" v-model="form.description" placeholder="Fibre plan, auto-debited" />
                            <InputError :message="form.errors.description" />
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox id="bill-variable" v-model:checked="form.is_variable" />
                            <Label for="bill-variable" class="font-normal">The amount varies — treat it as an estimate</Label>
                        </div>

                        <div class="flex items-center gap-2">
                            <Checkbox id="bill-active" v-model:checked="form.is_active" />
                            <Label for="bill-active" class="font-normal">Include in my forecast</Label>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="ghost" @click="dialogOpen = false">Cancel</Button>
                            <Button type="submit" :disabled="form.processing">
                                {{ editingId === null ? 'Add bill' : 'Save changes' }}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </SettingsLayout>
    </AppLayout>
</template>
