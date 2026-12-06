<script setup lang="ts">
defineProps<{ label: string; error?: string; hint?: string; class?: string }>();
</script>

<template>
    <label class="grid gap-1.5 text-sm" :class="$props.class">
        <span class="font-medium">{{ label }}</span>
        <slot />
        <span v-if="hint && !error" class="text-xs text-muted-foreground">{{ hint }}</span>
        <span v-if="error" class="text-xs text-red-600">{{ error }}</span>
    </label>
</template>
