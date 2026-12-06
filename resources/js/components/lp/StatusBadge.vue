<script setup lang="ts">
import { humanize } from '@/lib/format';
import { computed } from 'vue';

const props = defineProps<{ status: string; label?: string }>();

const tones: Record<string, string> = {
    // neutral
    todo: 'bg-muted text-muted-foreground',
    draft: 'bg-muted text-muted-foreground',
    planned: 'bg-muted text-muted-foreground',
    new: 'bg-lemon-200 text-ink',
    // in motion
    in_progress: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
    scheduled: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-200',
    logged: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
    internal_review: 'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-200',
    awaiting_client: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    pending_discussion: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    contacted: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
    proposal: 'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-200',
    // problems
    revisions: 'bg-orange-100 text-orange-900 dark:bg-orange-950 dark:text-orange-200',
    changes_requested: 'bg-orange-100 text-orange-900 dark:bg-orange-950 dark:text-orange-200',
    blocked: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    declined: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    lost: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    additional_charge: 'bg-fuchsia-100 text-fuchsia-800 dark:bg-fuchsia-950 dark:text-fuchsia-200',
    // done
    completed: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    approved: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    published: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    included: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    won: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    on_track: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    attention: 'bg-orange-100 text-orange-900 dark:bg-orange-950 dark:text-orange-200',
};

const labels: Record<string, string> = {
    awaiting_client: 'Awaiting client',
    revisions: 'Revisions required',
    attention: 'Needs attention',
    on_track: 'On track',
    logged: 'Logged · awaiting approval',
};

const cls = computed(() => tones[props.status] ?? 'bg-muted text-muted-foreground');
</script>

<template>
    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium" :class="cls">
        {{ label ?? labels[status] ?? humanize(status) }}
    </span>
</template>
