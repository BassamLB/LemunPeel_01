<script setup lang="ts">
defineProps<{ label: string; value: string | number; sub?: string; tone?: 'default' | 'lemon' | 'danger' }>();
</script>

<template>
    <div
        class="rounded-xl border p-4"
        :class="{
            'bg-card': !tone || tone === 'default',
            'border-lemon-300 bg-lemon-50 dark:border-lemon-700 dark:bg-lemon-900/20': tone === 'lemon',
            'border-red-200 bg-red-50 dark:border-red-900 dark:bg-red-950/30': tone === 'danger',
        }"
    >
        <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ label }}</div>
        <div class="mt-1 font-display text-3xl font-semibold tabular-nums tracking-tight">{{ value }}</div>
        <div v-if="sub" class="mt-1 text-xs text-muted-foreground">{{ sub }}</div>
    </div>
</template>
