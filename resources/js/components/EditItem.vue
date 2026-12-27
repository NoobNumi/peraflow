<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { reactive, watch } from 'vue';

type EditableItem = {
    type: string;
    name: string;
    balance: string;
};

const props = defineProps<{
    open: boolean;
    item: EditableItem | null;
    types: string[];
    title?: string;
    description?: string;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    save: [value: EditableItem];
}>();

// A local copy, so closing without saving leaves the original untouched.
const form = reactive<EditableItem>({ type: '', name: '', balance: '' });

watch(
    () => props.item,
    (item) => {
        form.type = item?.type ?? props.types[0] ?? '';
        form.name = item?.name ?? '';
        form.balance = item?.balance ?? '';
    },
    { immediate: true },
);

const submit = () => {
    if (!form.name.trim()) return;

    emit('save', {
        type: form.type,
        name: form.name.trim(),
        balance: form.balance || '0.00',
    });

    emit('update:open', false);
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-[425px]">
            <DialogHeader>
                <DialogTitle>{{ title ?? 'Edit item' }}</DialogTitle>
                <DialogDescription>
                    {{ description ?? 'Make your changes here. Click save when you are done.' }}
                </DialogDescription>
            </DialogHeader>

            <div class="grid gap-4">
                <div class="grid gap-3">
                    <Label for="edit-item-type">Type</Label>
                    <Select v-model="form.type">
                        <SelectTrigger id="edit-item-type" class="w-full">
                            <SelectValue placeholder="Select a type" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="type in types" :key="type" :value="type">
                                {{ type }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid gap-3">
                    <Label for="edit-item-name">Name</Label>
                    <Input id="edit-item-name" v-model="form.name" placeholder="BPI Savings" @keydown.enter.prevent="submit" />
                </div>

                <div class="grid gap-3">
                    <Label for="edit-item-balance">Balance</Label>
                    <Input id="edit-item-balance" v-model="form.balance" placeholder="25000" @keydown.enter.prevent="submit" />
                </div>
            </div>

            <DialogFooter>
                <Button variant="outline" @click="emit('update:open', false)">Cancel</Button>
                <Button :disabled="!form.name.trim()" @click="submit">Save changes</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
