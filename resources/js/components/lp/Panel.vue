<script setup lang="ts">
defineProps<{ title?: string; description?: string; flush?: boolean }>();
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header v-if="title || $slots.actions" class="flex items-center justify-between gap-3 border-b px-4 py-3">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-muted-foreground">{{ title }}</h2>
                <p v-if="description" class="text-xs text-muted-foreground">{{ description }}</p>
            </div>
            <div class="flex items-center gap-2"><slot name="actions" /></div>
        </header>
        <div :class="flush ? '' : 'p-4'"><slot /></div>
    </section>
</template>
