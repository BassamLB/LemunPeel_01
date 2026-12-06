<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// Lightweight month grid. Items need a `date` (ISO) and render via the default slot.
const props = defineProps<{ items: { id: number | string; date: string | null; [k: string]: any }[] }>();
const cursor = ref(new Date());

const days = computed(() => {
    const y = cursor.value.getFullYear();
    const m = cursor.value.getMonth();
    const first = new Date(y, m, 1);
    const offset = (first.getDay() + 6) % 7; // Monday first
    const start = new Date(y, m, 1 - offset);
    return Array.from({ length: 42 }, (_, i) => {
        const d = new Date(start);
        d.setDate(start.getDate() + i);
        const key = d.toDateString();
        return {
            d,
            inMonth: d.getMonth() === m,
            today: key === new Date().toDateString(),
            items: props.items.filter((it) => it.date && new Date(it.date).toDateString() === key),
        };
    });
});
const title = computed(() => cursor.value.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }));
const shift = (n: number) => (cursor.value = new Date(cursor.value.getFullYear(), cursor.value.getMonth() + n, 1));
</script>

<template>
    <div class="rounded-xl border bg-card">
        <div class="flex items-center justify-between border-b px-4 py-2">
            <button class="rounded p-1 hover:bg-muted" @click="shift(-1)"><ChevronLeft class="size-4" /></button>
            <div class="font-display font-semibold">{{ title }}</div>
            <button class="rounded p-1 hover:bg-muted" @click="shift(1)"><ChevronRight class="size-4" /></button>
        </div>
        <div class="grid grid-cols-7 border-b text-center text-xs text-muted-foreground">
            <div v-for="d in ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']" :key="d" class="py-1">{{ d }}</div>
        </div>
        <div class="grid grid-cols-7">
            <div
                v-for="(day, i) in days"
                :key="i"
                class="min-h-24 border-b border-r p-1 text-xs"
                :class="!day.inMonth && 'bg-muted/30 text-muted-foreground'"
            >
                <div class="mb-1 text-right">
                    <span :class="day.today && 'rounded-full bg-lemon-400 px-1.5 py-0.5 font-semibold text-ink'">{{ day.d.getDate() }}</span>
                </div>
                <div class="space-y-1">
                    <template v-for="it in day.items" :key="it.id"><slot :item="it" /></template>
                </div>
            </div>
        </div>
    </div>
</template>
