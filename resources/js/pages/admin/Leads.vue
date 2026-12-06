<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, humanize, inputClass } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps<{ leads: any[]; statuses: string[] }>();
const filter = ref<string>('all');
const drafts = reactive<Record<number, { status: string; internal_notes: string }>>(
    Object.fromEntries(props.leads.map((l) => [l.id, { status: l.status, internal_notes: l.internal_notes ?? '' }])),
);
const shown = computed(() => (filter.value === 'all' ? props.leads : props.leads.filter((l) => l.status === filter.value)));
const counts = computed(() => Object.fromEntries(props.statuses.map((s) => [s, props.leads.filter((l) => l.status === s).length])));
const save = (id: number) => router.put(route('admin.leads.update', id), drafts[id], { preserveScroll: true });
</script>

<template>
    <Head title="Leads" />
    <AppLayout :breadcrumbs="[{ title: 'Leads', href: '/admin/leads' }]">
        <div class="space-y-6">
            <PageHeader title="Leads" description="Inquiries from the public website. Track them from first contact to signed client." />
            <div class="flex flex-wrap gap-2">
                <button class="rounded-full border px-3 py-1 text-sm" :class="filter === 'all' && 'bg-ink text-lemon-300'" @click="filter = 'all'">
                    All · {{ leads.length }}
                </button>
                <button
                    v-for="s in statuses"
                    :key="s"
                    class="rounded-full border px-3 py-1 text-sm capitalize"
                    :class="filter === s && 'bg-ink text-lemon-300'"
                    @click="filter = s"
                >
                    {{ s }} · {{ counts[s] }}
                </button>
            </div>
            <div class="space-y-3">
                <div v-for="l in shown" :key="l.id" class="grid gap-4 rounded-xl border bg-card p-4 md:grid-cols-[1fr_300px]">
                    <div class="text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ l.name }}</span
                            ><span v-if="l.company" class="text-muted-foreground">· {{ l.company }}</span
                            ><StatusBadge :status="l.status" />
                        </div>
                        <div class="text-xs text-muted-foreground">
                            <a :href="`mailto:${l.email}`" class="underline">{{ l.email }}</a
                            >{{ l.phone ? ' · ' + l.phone : '' }} · {{ fmtDate(l.created_at) }}
                        </div>
                        <div v-if="l.services?.length" class="mt-1 flex flex-wrap gap-1">
                            <span v-for="s in l.services" :key="s" class="rounded bg-lemon-100 px-1.5 text-xs text-ink">{{ humanize(s) }}</span>
                        </div>
                        <p class="mt-2 whitespace-pre-line">{{ l.message }}</p>
                    </div>
                    <form class="grid gap-2" @submit.prevent="save(l.id)">
                        <select v-model="drafts[l.id].status" :class="inputClass">
                            <option v-for="s in statuses" :key="s" :value="s">{{ humanize(s) }}</option>
                        </select>
                        <textarea v-model="drafts[l.id].internal_notes" rows="3" :class="inputClass" placeholder="Follow-up notes" />
                        <Button size="sm">Save</Button>
                    </form>
                </div>
                <EmptyState v-if="!shown.length" text="No leads here yet." />
            </div>
        </div>
    </AppLayout>
</template>
