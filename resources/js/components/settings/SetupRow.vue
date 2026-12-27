<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Pencil, Trash2 } from 'lucide-vue-next';

/**
 * One item in a financial-setup list. Disabling an item leaves it in place but
 * takes it out of every future calculation.
 */
defineProps<{
    name: string;
    meta?: string | null;
    amount?: string | null;
    amountNote?: string | null;
    /** Omitted for accounts, which have nothing to switch off. */
    active?: boolean;
    toggleLabel?: string;
}>();

defineEmits<{
    (e: 'edit'): void;
    (e: 'remove'): void;
    (e: 'toggle', value: boolean): void;
}>();
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-3 transition-opacity"
        :class="{ 'opacity-50': active === false }"
    >
        <div class="min-w-0">
            <p class="truncate text-sm font-medium">{{ name }}</p>
            <p v-if="meta" class="mt-0.5 truncate text-xs text-muted-foreground">{{ meta }}</p>
        </div>

        <div class="flex items-center gap-3">
            <div v-if="amount" class="text-right">
                <p class="text-sm font-medium">{{ amount }}</p>
                <p v-if="amountNote" class="text-xs text-muted-foreground">{{ amountNote }}</p>
            </div>

            <Switch
                v-if="active !== undefined"
                :model-value="active"
                :aria-label="toggleLabel ?? `Include ${name} in the forecast`"
                @update:model-value="$emit('toggle', $event)"
            />

            <Button variant="ghost" size="icon" class="size-8" :aria-label="`Edit ${name}`" @click="$emit('edit')">
                <Pencil class="size-3.5" />
            </Button>
            <Button variant="ghost" size="icon" class="size-8" :aria-label="`Delete ${name}`" @click="$emit('remove')">
                <Trash2 class="size-3.5 text-muted-foreground" />
            </Button>
        </div>
    </div>
</template>
