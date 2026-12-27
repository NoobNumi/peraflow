<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Plus } from 'lucide-vue-next';

/**
 * The shared shell for every financial-setup list: a heading, the rows, an
 * empty state that explains the section is optional, and one add button.
 */
defineProps<{
    title: string;
    description: string;
    addLabel: string;
    isEmpty: boolean;
    emptyMessage: string;
}>();

defineEmits<{
    (e: 'add'): void;
}>();
</script>

<template>
    <div class="space-y-4">
        <HeadingSmall :title="title" :description="description" />

        <div v-if="isEmpty" class="rounded-xl border border-dashed p-6 text-center">
            <p class="text-sm text-muted-foreground">{{ emptyMessage }}</p>
        </div>

        <div v-else class="space-y-2">
            <slot />
        </div>

        <Button variant="outline" size="sm" @click="$emit('add')">
            <Plus /> {{ addLabel }}
        </Button>
    </div>
</template>
