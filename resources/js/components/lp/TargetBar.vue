<script setup lang="ts">
import { num, targetText, unitLabel } from '@/lib/format';
import { computed } from 'vue';

export interface ProgressRow {
    id: number;
    label: string;
    unit: string;
    account?: string | null;
    used: number;
    min: number | null;
    max: number | null;
    unlimited: boolean;
    remaining: number | null;
    remaining_to_min: number | null;
    rollover?: number;
    adjustment?: number;
    adjustment_note?: string | null;
    at_risk?: boolean;
    nearly_used?: boolean;
}

const props = defineProps<{ row: ProgressRow; compact?: boolean }>();

const scale = computed(() => Math.max(props.row.max ?? props.row.min ?? 1, props.row.used, 1));
const usedPct = computed(() => Math.min(100, (props.row.used / scale.value) * 100));
const minPct = computed(() =>
    props.row.min !== null && props.row.max !== null && props.row.min !== props.row.max ? (props.row.min / scale.value) * 100 : null,
);

const sub = computed(() => {
    const r = props.row;
    if (r.unlimited) return 'Unlimited allowance';
    if (r.unit === 'hours') return `${num(r.remaining)} hours remaining`;
    if (r.min !== null && r.max !== null && r.min !== r.max) {
        return `${num(r.remaining_to_min)} to minimum · ${num(r.remaining)} to upper target`;
    }
    return `${num(r.remaining)} remaining`;
});
</script>

<template>
    <div>
        <div class="flex items-baseline justify-between gap-3">
            <div class="min-w-0">
                <div class="truncate text-sm font-medium">{{ row.label }}</div>
                <div v-if="row.account && !compact" class="truncate text-xs text-muted-foreground">{{ row.account }}</div>
            </div>
            <div class="shrink-0 text-sm tabular-nums">
                <span class="font-semibold">{{ targetText(row) }}</span>
                <span class="ml-1 text-xs text-muted-foreground">{{ unitLabel[row.unit] }}</span>
            </div>
        </div>
        <div v-if="!row.unlimited" class="relative mt-2 h-2 overflow-hidden rounded-full bg-muted">
            <div
                class="h-full rounded-full transition-all"
                :class="row.at_risk ? 'bg-red-400' : row.nearly_used ? 'bg-amber-500' : 'bg-lemon-400'"
                :style="{ width: usedPct + '%' }"
            />
            <div v-if="minPct !== null" class="absolute top-0 h-full w-0.5 bg-foreground/40" :style="{ left: minPct + '%' }" title="Minimum" />
        </div>
        <div v-if="!compact" class="mt-1 flex justify-between text-xs text-muted-foreground">
            <span>{{ sub }}</span>
            <span v-if="row.rollover" class="text-lemon-700">+{{ num(row.rollover) }} rolled over</span>
            <span v-if="row.adjustment" :title="row.adjustment_note ?? ''"
                >{{ row.adjustment > 0 ? '+' : '' }}{{ num(row.adjustment) }} adjusted</span
            >
        </div>
    </div>
</template>
