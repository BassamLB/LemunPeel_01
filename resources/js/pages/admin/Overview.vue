<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatCard from '@/components/lp/StatCard.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import TargetBar, { type ProgressRow } from '@/components/lp/TargetBar.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtDateTime, fmtTime } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, ArrowRight, Info } from 'lucide-vue-next';

defineProps<{
    stats: Record<string, number>;
    clients: { id: number; name: string; team: string[]; period: string | null; health: string; progress: ProgressRow[] }[];
    alerts: { level: string; text: string; href: string }[];
    upcoming: any[];
    deadlines: any[];
    workload: { id: number; name: string; open: number; job_roles: string[] | null }[];
}>();
</script>

<template>
    <Head title="Agency overview" />
    <AppLayout :breadcrumbs="[{ title: 'Agency overview', href: '/admin' }]">
        <div class="space-y-6">
            <PageHeader
                eyebrow="Founder workspace"
                title="Agency at a glance"
                description="Delivery, workload and everything that needs your decision."
            />

            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                <StatCard label="Active clients" :value="String(stats.clients).padStart(2, '0')" />
                <StatCard label="Employees" :value="String(stats.employees).padStart(2, '0')" />
                <StatCard
                    label="Pending reviews"
                    :value="String(stats.pendingReviews).padStart(2, '0')"
                    :tone="stats.pendingReviews ? 'lemon' : 'default'"
                />
                <StatCard label="Awaiting client" :value="stats.awaitingClient" />
                <StatCard label="Overdue tasks" :value="stats.overdue" :tone="stats.overdue ? 'danger' : 'default'" />
                <StatCard label="New leads" :value="stats.newLeads" />
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-4 lg:col-span-2">
                    <Link
                        v-for="c in clients"
                        :key="c.id"
                        :href="route('admin.clients.show', c.id)"
                        class="block rounded-xl border bg-card p-4 transition hover:border-lemon-400"
                    >
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-display text-lg font-semibold">{{ c.name }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ c.period ?? 'No agreement yet' }} · {{ c.team.join(', ') || 'No team assigned' }}
                                </div>
                            </div>
                            <StatusBadge :status="c.health" />
                        </div>
                        <div v-if="c.progress.length" class="grid gap-4 sm:grid-cols-2">
                            <TargetBar v-for="row in c.progress" :key="row.id" :row="row" />
                        </div>
                        <EmptyState v-else text="Configure an agreement to start tracking this client." />
                    </Link>
                    <EmptyState v-if="!clients.length" text="No active clients yet." />
                </div>

                <div class="space-y-4">
                    <Panel title="Requires your attention" flush>
                        <ul class="divide-y">
                            <li v-for="(a, i) in alerts" :key="i">
                                <Link :href="a.href" class="flex items-start gap-2 px-4 py-3 text-sm hover:bg-muted/50">
                                    <AlertTriangle
                                        v-if="a.level !== 'info'"
                                        class="mt-0.5 size-4 shrink-0"
                                        :class="a.level === 'danger' ? 'text-red-500' : 'text-amber-500'"
                                    />
                                    <Info v-else class="mt-0.5 size-4 shrink-0 text-sky-500" />
                                    <span class="flex-1">{{ a.text }}</span>
                                    <ArrowRight class="mt-0.5 size-4 text-muted-foreground" />
                                </Link>
                            </li>
                            <li v-if="!alerts.length" class="px-4 py-6 text-center text-sm text-muted-foreground">
                                All clear. Nothing needs you right now.
                            </li>
                        </ul>
                    </Panel>

                    <Panel title="Upcoming shoots" flush>
                        <ul class="divide-y">
                            <li v-for="s in upcoming" :key="s.id" class="px-4 py-3 text-sm">
                                <Link :href="route('work.shoots.show', s.id)" class="flex justify-between gap-2">
                                    <span>
                                        <span class="font-medium">{{ s.topic }}</span>
                                        <span class="block text-xs text-muted-foreground">{{ s.client }} · {{ s.creator }}</span>
                                    </span>
                                    <span class="text-right text-xs text-muted-foreground"
                                        >{{ fmtDate(s.shoot_date, { weekday: 'short', month: 'short', day: 'numeric' }) }}<br />{{
                                            fmtTime(s.scheduled_start)
                                        }}</span
                                    >
                                </Link>
                            </li>
                            <li v-if="!upcoming.length" class="px-4 py-4 text-sm text-muted-foreground">No shoots scheduled.</li>
                        </ul>
                    </Panel>

                    <Panel title="Deadlines · next 7 days" flush>
                        <ul class="divide-y">
                            <li v-for="t in deadlines" :key="t.id" class="flex justify-between gap-2 px-4 py-3 text-sm">
                                <span>
                                    <span class="font-medium">{{ t.title }}</span>
                                    <span class="block text-xs text-muted-foreground">{{ t.client }} · {{ t.assignee }}</span>
                                </span>
                                <span class="text-right text-xs text-muted-foreground">{{ fmtDateTime(t.due_at) }}</span>
                            </li>
                            <li v-if="!deadlines.length" class="px-4 py-4 text-sm text-muted-foreground">No deadlines this week.</li>
                        </ul>
                    </Panel>

                    <Panel title="Workload · due this week">
                        <div v-for="u in workload" :key="u.id" class="mb-3 last:mb-0">
                            <div class="flex justify-between text-sm">
                                <Link :href="route('work.tasks.index', { assignee: u.id })" class="hover:underline">{{ u.name }}</Link>
                                <span class="tabular-nums text-muted-foreground">{{ u.open }} open</span>
                            </div>
                            <div class="mt-1 h-1.5 rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full"
                                    :class="u.open > 12 ? 'bg-red-400' : 'bg-ink dark:bg-lemon-400'"
                                    :style="{ width: Math.min(100, (u.open / 15) * 100) + '%' }"
                                />
                            </div>
                        </div>
                    </Panel>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
