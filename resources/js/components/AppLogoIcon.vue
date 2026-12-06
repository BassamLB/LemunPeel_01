<script setup lang="ts">
defineOptions({ inheritAttrs: false });
defineProps<{ className?: string }>();
</script>

<template>
    <!-- Lemon slice mark -->
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" :class="className" v-bind="$attrs">
        <circle cx="20" cy="20" r="18" fill="#f7d51d" />
        <circle cx="20" cy="20" r="14.5" fill="#fff9c2" />
        <g fill="#f7d51d">
            <path v-for="i in 8" :key="i" :transform="`rotate(${i * 45} 20 20)`" d="M20 20 L17.2 8.2 A12 12 0 0 1 22.8 8.2 Z" />
        </g>
        <circle cx="20" cy="20" r="1.8" fill="#fff9c2" />
    </svg>
</template>
