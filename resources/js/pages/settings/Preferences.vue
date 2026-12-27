<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import type { BreadcrumbItem, SharedData, User } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';

defineProps<{
    currencies: Array<{ code: string; label: string }>;
}>();

const page = usePage<SharedData>();
const user = page.props.auth.user as User & { currency?: string; reminders_enabled?: boolean };

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Settings', href: '/settings/accounts' },
    { title: 'Currency & reminders', href: '/settings/preferences' },
];

const form = useForm({
    currency: user.currency ?? 'PHP',
    reminders_enabled: user.reminders_enabled ?? true,
});

const submit = () => form.patch(route('preferences.update'), { preserveScroll: true });
</script>

<template>
    <Head title="Currency & reminders" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall title="Preferences" description="How PeraFlow displays your money and when it nudges you." />

                <form class="space-y-6" @submit.prevent="submit">
                    <div class="grid gap-2">
                        <Label for="currency">Currency</Label>
                        <Select v-model="form.currency">
                            <SelectTrigger id="currency" class="w-full">
                                <SelectValue placeholder="Select a currency" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem v-for="currency in currencies" :key="currency.code" :value="currency.code">
                                    {{ currency.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="text-xs text-muted-foreground">Used to format every amount. It does not convert existing balances.</p>
                        <InputError :message="form.errors.currency" />
                    </div>

                    <div class="flex items-start justify-between gap-4 rounded-xl border p-4">
                        <div>
                            <Label for="reminders" class="text-sm font-medium">Reminders</Label>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Get nudged about bills that are coming due and money that needs to be reserved.
                            </p>
                        </div>
                        <Switch id="reminders" v-model="form.reminders_enabled" aria-label="Enable reminders" />
                    </div>

                    <div class="flex items-center gap-3">
                        <Button type="submit" :disabled="form.processing">Save preferences</Button>
                        <Transition
                            enter-active-class="transition ease-in-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition ease-in-out"
                            leave-to-class="opacity-0"
                        >
                            <p v-show="form.recentlySuccessful" class="text-sm text-muted-foreground">Saved.</p>
                        </Transition>
                    </div>
                </form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
