<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtDateTime, humanize, inputClass } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

defineProps<{ pending: any[]; history: any[] }>();
const notes = reactive<Record<number, string>>({});
const asking = ref<number | null>(null);
const decide = (id: number, decision: 'approved' | 'changes_requested') =>
    router.post(
        route('portal.approvals.decide', id),
        { decision, body: notes[id] ?? null },
        {
            preserveScroll: true,
            onSuccess: () => {
                asking.value = null;
                delete notes[id];
            },
        },
    );
</script>

<template>
    <Head title="Approvals" />
    <AppLayout :breadcrumbs="[{ title: 'Approvals', href: '/portal/approvals' }]">
        <div class="space-y-6">
            <PageHeader title="Approvals" description="Preview work, approve it, or ask for changes. Every decision is recorded." />

            <div class="space-y-4">
                <div v-for="a in pending" :key="a.id" class="rounded-xl border bg-card p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="font-display text-lg font-semibold">{{ a.title }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ humanize(a.kind) }}{{ a.shoot_reference ? ' · from shoot ' + a.shoot_reference : '' }} · sent
                                {{ fmtDate(a.updated_at) }}
                            </div>
                        </div>
                        <a
                            v-if="a.url"
                            :href="a.url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1 rounded-md border px-3 py-1.5 text-sm"
                            >Preview <ExternalLink class="size-4"
                        /></a>
                    </div>
                    <img v-if="a.preview_url" :src="a.preview_url" alt="" class="mt-3 max-h-80 rounded-lg border object-contain" />
                    <ul v-if="a.feedback.length" class="mt-3 space-y-1 text-xs text-muted-foreground">
                        <li v-for="(f, i) in a.feedback" :key="i">
                            {{ f.by }} · {{ humanize(f.action) }}{{ f.body ? ': ' + f.body : '' }} · {{ fmtDateTime(f.at) }}
                        </li>
                    </ul>
                    <div v-if="asking === a.id" class="mt-3 grid gap-2">
                        <textarea v-model="notes[a.id]" rows="3" :class="inputClass" placeholder="What should change?" />
                        <div class="flex gap-2">
                            <Button size="sm" :disabled="!notes[a.id]" @click="decide(a.id, 'changes_requested')">Send change request</Button>
                            <Button size="sm" variant="ghost" @click="asking = null">Cancel</Button>
                        </div>
                    </div>
                    <div v-else class="mt-4 flex gap-2">
                        <Button @click="decide(a.id, 'approved')">Approve</Button>
                        <Button variant="outline" @click="asking = a.id">Request changes</Button>
                    </div>
                </div>
                <EmptyState v-if="!pending.length" text="You're all caught up. Nothing is waiting for your approval." />
            </div>

            <Panel v-if="history.length" title="History" flush>
                <ul class="divide-y">
                    <li v-for="a in history" :key="a.id" class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <span
                            >{{ a.title }} <span class="text-xs text-muted-foreground">· {{ humanize(a.kind) }}</span></span
                        >
                        <span class="flex items-center gap-2">
                            <span class="text-xs text-muted-foreground">{{ fmtDate(a.approved_at ?? a.updated_at) }}</span>
                            <StatusBadge :status="a.status" />
                        </span>
                    </li>
                </ul>
            </Panel>
        </div>
    </AppLayout>
</template>
