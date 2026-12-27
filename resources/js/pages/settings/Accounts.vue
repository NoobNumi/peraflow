<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import SetupRow from '@/components/settings/SetupRow.vue';
import SetupSection from '@/components/settings/SetupSection.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatCurrency } from '@/lib/currency';
import type { BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface AccountRecord {
    id: number;
    name: string;
    type: string;
    balance: number;
}

const props = defineProps<{
    accounts: AccountRecord[];
    types: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Settings', href: '/settings/accounts' },
    { title: 'Accounts & balances', href: '/settings/accounts' },
];

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    type: props.types[0] ?? 'Bank',
    balance: '0',
});

const totalBalance = computed(() => props.accounts.reduce((sum, account) => sum + account.balance, 0));

const openCreate = () => {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    dialogOpen.value = true;
};

const openEdit = (account: AccountRecord) => {
    editingId.value = account.id;
    form.clearErrors();
    form.name = account.name;
    form.type = account.type;
    form.balance = String(account.balance);
    dialogOpen.value = true;
};

const submit = () => {
    const onSuccess = () => {
        dialogOpen.value = false;
        form.reset();
    };

    if (editingId.value === null) {
        form.post(route('accounts.store'), { preserveScroll: true, onSuccess });
    } else {
        form.patch(route('accounts.update', editingId.value), { preserveScroll: true, onSuccess });
    }
};

const remove = (account: AccountRecord) => {
    form.delete(route('accounts.destroy', account.id), { preserveScroll: true });
};
</script>

<template>
    <Head title="Accounts & balances" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <SetupSection
                title="Accounts & balances"
                description="Every place you keep money. Add as many or as few as you like — these add up to the money you have."
                add-label="Add account"
                :is-empty="accounts.length === 0"
                empty-message="No accounts yet. Add the first place you keep money to start your forecast."
                @add="openCreate"
            >
                <SetupRow
                    v-for="account in accounts"
                    :key="account.id"
                    :name="account.name"
                    :meta="account.type"
                    :amount="formatCurrency(account.balance)"
                    @edit="openEdit(account)"
                    @remove="remove(account)"
                />
            </SetupSection>

            <p v-if="accounts.length" class="text-sm text-muted-foreground">
                Total across your accounts: <span class="font-medium text-foreground">{{ formatCurrency(totalBalance) }}</span>
            </p>

            <Dialog v-model:open="dialogOpen">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{{ editingId === null ? 'Add account' : 'Edit account' }}</DialogTitle>
                        <DialogDescription>The type is only a label. It doesn't change how the balance is used.</DialogDescription>
                    </DialogHeader>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid gap-2">
                            <Label for="account-name">Account name</Label>
                            <Input id="account-name" v-model="form.name" placeholder="Add Account" required />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="account-balance">Current balance</Label>
                            <Input id="account-balance" v-model="form.balance" type="number" step="0.01" placeholder="0.00" required />
                            <InputError :message="form.errors.balance" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="account-type">Type (optional label)</Label>
                            <Select v-model="form.type">
                                <SelectTrigger id="account-type" class="w-full">
                                    <SelectValue placeholder="Select a type" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem v-for="type in types" :key="type" :value="type">{{ type }}</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.type" />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="ghost" @click="dialogOpen = false">Cancel</Button>
                            <Button type="submit" :disabled="form.processing">
                                {{ editingId === null ? 'Add account' : 'Save changes' }}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </SettingsLayout>
    </AppLayout>
</template>
