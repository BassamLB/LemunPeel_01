<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, humanize, inputClass } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps<{ requests: any[]; staff: { id: number; name: string }[]; options: any }>();
const drafts = reactive<Record<number, { classification: string; founder_note: string; assigned_user_id: number | null }>>(
    Object.fromEntries(
        props.requests.map((r) => [r.id, { classification: r.classification, founder_note: r.founder_note ?? '', assigned_user_id: null }]),
    ),
);
const save = (id: number) => router.put(route('admin.requests.update', id), drafts[id], { preserveScroll: true });
</script>

<template>
    <Head title="Client requests" />
    <AppLayout :breadcrumbs="[{ title: 'Client requests', href: '/admin/requests' }]">
        <div class="space-y-6">
            <PageHeader
                title="Client requests"
                description="Classify additional requests. Out-of-scope work becomes a task only after you approve it."
            />
            <div class="space-y-3">
                <div v-for="r in requests" :key="r.id" class="grid gap-4 rounded-xl border bg-card p-4 md:grid-cols-[1fr_340px]">
                    <div class="text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ humanize(r.type) }}</span>
                            <StatusBadge :status="r.classification" />
                        </div>
                        <div class="text-xs text-muted-foreground">
                            {{ r.client }} · {{ r.by ?? 'client' }} · sent {{ fmtDate(r.created_at)
                            }}{{ r.desired_date ? ' · wanted by ' + fmtDate(r.desired_date) : '' }}
                        </div>
                        <p class="mt-2 whitespace-pre-line">{{ r.description }}</p>
                        <p v-if="r.task" class="mt-2 text-xs">
                            Task created: <strong>{{ r.task.title }}</strong> ({{ humanize(r.task.status) }})
                        </p>
                    </div>
                    <form class="grid gap-2" @submit.prevent="save(r.id)">
                        <select v-model="drafts[r.id].classification" :class="inputClass">
                            <option v-for="c in options.classifications" :key="c" :value="c">{{ humanize(c) }}</option>
                        </select>
                        <select
                            v-if="!r.task && ['approved', 'included'].includes(drafts[r.id].classification)"
                            v-model="drafts[r.id].assigned_user_id"
                            :class="inputClass"
                        >
                            <option :value="null">Assign task to…</option>
                            <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                        </select>
                        <textarea v-model="drafts[r.id].founder_note" rows="2" :class="inputClass" placeholder="Note (pricing, scope…)" />
                        <Button size="sm">Save</Button>
                    </form>
                </div>
                <EmptyState v-if="!requests.length" text="No requests yet." />
            </div>
        </div>
    </AppLayout>
</template>
