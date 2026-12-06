<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtTime, humanize, num } from '@/lib/format';
import { Head } from '@inertiajs/vue3';
import { Download, ExternalLink } from 'lucide-vue-next';

defineProps<{ shoot: any; assets: any[] }>();
</script>

<template>
    <Head :title="shoot.reference" />
    <AppLayout
        :breadcrumbs="[
            { title: 'This month', href: '/portal' },
            { title: shoot.reference, href: '#' },
        ]"
    >
        <div class="space-y-6">
            <PageHeader
                :eyebrow="shoot.reference"
                :title="shoot.topic"
                :description="`${fmtDate(shoot.shoot_date, { dateStyle: 'full' })} · ${shoot.location ?? ''}`"
            >
                <StatusBadge :status="shoot.status === 'approved' ? 'completed' : shoot.status" />
            </PageHeader>
            <Panel title="Shoot details">
                <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-xs text-muted-foreground">Content creator</dt>
                        <dd>{{ shoot.creator }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Scheduled</dt>
                        <dd>{{ shoot.scheduled_start ? fmtTime(shoot.scheduled_start) + '–' + fmtTime(shoot.scheduled_end) : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Actual</dt>
                        <dd>{{ shoot.actual_start ? fmtTime(shoot.actual_start) + '–' + fmtTime(shoot.actual_end) : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Duration counted</dt>
                        <dd class="font-semibold">{{ shoot.status === 'approved' ? num(shoot.actual_hours) + ' h' : 'Pending' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Photos delivered</dt>
                        <dd>{{ shoot.photos_delivered }}</dd>
                    </div>
                </dl>
                <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <div class="text-xs text-muted-foreground">Objective</div>
                        <p class="whitespace-pre-line">{{ shoot.objective || '—' }}</p>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Captured content</div>
                        <p class="whitespace-pre-line">{{ shoot.content_description || '—' }}</p>
                    </div>
                    <div v-if="shoot.remaining_editing">
                        <div class="text-xs text-muted-foreground">Remaining editing</div>
                        <p class="whitespace-pre-line">{{ shoot.remaining_editing }}</p>
                    </div>
                </div>
            </Panel>
            <Panel title="Deliverables from this shoot" flush>
                <ul class="divide-y">
                    <li v-for="a in assets" :key="a.id" class="px-4 py-3 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ a.title }}</span>
                            <span class="text-xs text-muted-foreground">{{ humanize(a.kind) }}</span>
                            <StatusBadge :status="a.status" />
                            <a
                                v-if="a.url && a.status === 'approved'"
                                :href="a.url"
                                target="_blank"
                                rel="noopener"
                                class="ml-auto inline-flex items-center gap-1 text-xs underline"
                                ><Download class="size-3" /> Download</a
                            >
                        </div>
                        <div v-if="a.publications.length" class="mt-1 flex flex-wrap gap-2 text-xs text-muted-foreground">
                            Published on:
                            <a
                                v-for="p in a.publications"
                                :key="p.id"
                                :href="p.live_link"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-0.5 underline"
                                >{{ p.account?.split(' · ')[0] }} <ExternalLink class="size-3"
                            /></a>
                        </div>
                    </li>
                    <li v-if="!assets.length" class="p-4"><EmptyState text="Deliverables appear here once they're ready for you." /></li>
                </ul>
            </Panel>
        </div>
    </AppLayout>
</template>
