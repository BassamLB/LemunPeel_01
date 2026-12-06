<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtDateTime, humanize, inputClass, num } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { reactive } from 'vue';

defineProps<{ shoots: any[]; assets: any[] }>();
const notes = reactive<Record<number, string>>({});
const approveShoot = (id: number) => router.post(route('admin.shoots.approve', id), {}, { preserveScroll: true });
const review = (id: number, decision: string) =>
    router.post(route('admin.assets.review', id), { decision, body: notes[id] ?? null }, { preserveScroll: true, onSuccess: () => delete notes[id] });
</script>

<template>
    <Head title="Reviews" />
    <AppLayout :breadcrumbs="[{ title: 'Reviews', href: '/admin/reviews' }]">
        <div class="space-y-6">
            <PageHeader
                title="Reviews"
                description="Approve logged shoots (this deducts actual hours) and review work before it reaches the client."
            />

            <Panel title="Shoot logs awaiting approval" flush>
                <ul class="divide-y">
                    <li v-for="s in shoots" :key="s.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <Link :href="route('work.shoots.show', s.id)" class="min-w-0 text-sm">
                            <div class="font-medium">
                                {{ s.reference }} · {{ s.topic }} <span class="text-muted-foreground">· {{ s.client }}</span>
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ fmtDate(s.shoot_date) }} · {{ s.creator }} · scheduled {{ num(s.scheduled_hours) }} h · actual
                                <strong>{{ num(s.actual_hours) }} h</strong> · {{ s.photos_delivered }} photos
                            </div>
                        </Link>
                        <Button size="sm" @click="approveShoot(s.id)">Approve {{ num(s.actual_hours) }} h</Button>
                    </li>
                    <li v-if="!shoots.length" class="p-4"><EmptyState text="No shoot logs waiting." /></li>
                </ul>
            </Panel>

            <Panel title="Work in review" flush>
                <ul class="divide-y">
                    <li v-for="a in assets" :key="a.id" class="grid gap-3 px-4 py-4 md:grid-cols-[1fr_320px]">
                        <div class="text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{ a.title }}</span>
                                <StatusBadge :status="a.status" />
                                <span v-if="a.is_revision" class="rounded bg-muted px-1.5 text-xs">Revision</span>
                            </div>
                            <div class="mt-0.5 text-xs text-muted-foreground">
                                {{ a.client }} · {{ humanize(a.kind) }} · by {{ a.creator
                                }}{{ a.shoot_reference ? ' · from ' + a.shoot_reference : '' }}
                            </div>
                            <a v-if="a.url" :href="a.url" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-xs underline"
                                >Open file <ExternalLink class="size-3"
                            /></a>
                            <p v-if="a.internal_notes" class="mt-2 rounded bg-muted/60 p-2 text-xs">🔒 {{ a.internal_notes }}</p>
                            <ul v-if="a.feedback.length" class="mt-2 space-y-1 text-xs">
                                <li v-for="(f, i) in a.feedback" :key="i" :class="f.internal ? 'text-muted-foreground' : ''">
                                    <strong>{{ f.by }}</strong> {{ humanize(f.action) }}{{ f.body ? ': ' + f.body : '' }} · {{ fmtDateTime(f.at) }}
                                    <span v-if="f.internal">🔒</span>
                                </li>
                            </ul>
                        </div>
                        <div v-if="a.status === 'internal_review'" class="space-y-2">
                            <textarea v-model="notes[a.id]" rows="2" :class="inputClass" placeholder="Internal feedback (optional)" />
                            <div class="flex flex-wrap gap-2">
                                <Button size="sm" @click="review(a.id, 'send_to_client')">Send to client</Button>
                                <Button size="sm" variant="outline" @click="review(a.id, 'approve')">Approve directly</Button>
                                <Button size="sm" variant="ghost" @click="review(a.id, 'request_revision')">Request revision</Button>
                            </div>
                        </div>
                        <div v-else class="text-xs text-muted-foreground md:text-right">
                            {{
                                a.status === 'awaiting_client'
                                    ? 'Waiting on client since ' + fmtDate(a.updated_at)
                                    : 'Client asked for changes. The task is back with the creator.'
                            }}
                        </div>
                    </li>
                    <li v-if="!assets.length" class="p-4"><EmptyState text="Nothing in review." /></li>
                </ul>
            </Panel>
        </div>
    </AppLayout>
</template>
