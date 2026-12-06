<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatCard from '@/components/lp/StatCard.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import TargetBar from '@/components/lp/TargetBar.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtDateTime, fmtTime, num } from '@/lib/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Camera, Check } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    today: any[];
    overdue: any[];
    revisions: any[];
    week: any[];
    completedToday: number;
    shoots: any[];
    targets: { client: string; progress: any[] }[];
    feedback: { by: string; body: string; at: string }[];
}>();

const user = computed(() => (usePage().props as any).auth.user);
const remainingMinutes = computed(() => props.today.reduce((s, t) => s + (t.estimated_minutes ?? 0), 0));
const complete = (id: number) => router.put(route('work.tasks.update', id), { status: 'completed' }, { preserveScroll: true });
const greeting = computed(() => {
    const h = new Date().getHours();
    return h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening';
});
</script>

<template>
    <Head title="Today" />
    <AppLayout :breadcrumbs="[{ title: 'Today', href: '/work' }]">
        <div class="space-y-6">
            <PageHeader
                eyebrow="Employee workspace · Today"
                :title="`${greeting}, ${user.name.split(' ')[0]}`"
                :description="fmtDate(new Date().toISOString(), { weekday: 'long', month: 'long', day: 'numeric' })"
            >
                <Button as-child variant="outline"
                    ><Link :href="route('work.shoots.index', { new: 1 })"><Camera class="size-4" /> Log a shoot</Link></Button
                >
            </PageHeader>

            <div class="grid grid-cols-3 gap-3">
                <StatCard label="Tasks today" :value="today.length + completedToday" />
                <StatCard label="Completed" :value="completedToday" />
                <StatCard label="Remaining work" :value="num(remainingMinutes / 60) + 'h'" tone="lemon" />
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <Panel title="Today" flush>
                        <ul class="divide-y">
                            <li v-for="t in today" :key="t.id" class="flex items-center gap-3 px-4 py-3">
                                <button
                                    class="flex size-6 shrink-0 items-center justify-center rounded-full border-2 hover:border-lemon-500 hover:bg-lemon-100"
                                    title="Mark complete"
                                    @click="complete(t.id)"
                                >
                                    <Check class="size-3 opacity-0 hover:opacity-100" />
                                </button>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-medium">{{ t.title }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ t.client ?? 'Internal' }} ·
                                        {{ t.start_at ? fmtTime(t.start_at) + '–' + fmtTime(t.due_at) : 'due ' + fmtTime(t.due_at) }}
                                    </div>
                                </div>
                                <StatusBadge :status="t.status" />
                            </li>
                            <li v-if="!today.length" class="p-4"><EmptyState text="Nothing scheduled for today." /></li>
                        </ul>
                    </Panel>

                    <Panel v-if="overdue.length || revisions.length" title="Needs attention" flush>
                        <ul class="divide-y">
                            <li
                                v-for="t in [...overdue, ...revisions]"
                                :key="'a' + t.id"
                                class="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                            >
                                <div>
                                    <div class="font-medium">{{ t.title }}</div>
                                    <div class="text-xs text-muted-foreground">{{ t.client }} · due {{ fmtDateTime(t.due_at) }}</div>
                                </div>
                                <StatusBadge :status="t.overdue ? 'blocked' : t.status" :label="t.overdue ? 'Overdue' : undefined" />
                            </li>
                        </ul>
                    </Panel>

                    <Panel title="This week" flush>
                        <template #actions><Link :href="route('work.tasks.index')" class="text-xs underline">All tasks →</Link></template>
                        <ul class="divide-y">
                            <li v-for="t in week" :key="'w' + t.id" class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                                <span class="truncate"
                                    >{{ t.title }} <span class="text-xs text-muted-foreground">· {{ t.client }}</span></span
                                >
                                <span class="shrink-0 text-xs text-muted-foreground">{{
                                    fmtDate(t.due_at, { weekday: 'short', day: 'numeric' })
                                }}</span>
                            </li>
                            <li v-if="!week.length" class="px-4 py-4 text-sm text-muted-foreground">No deadlines this week.</li>
                        </ul>
                    </Panel>
                </div>

                <div class="space-y-6">
                    <Panel v-if="shoots.length" title="My upcoming shoots" flush>
                        <ul class="divide-y">
                            <li v-for="s in shoots" :key="s.id" class="px-4 py-3 text-sm">
                                <Link :href="route('work.shoots.show', s.id)">
                                    <div class="font-medium">{{ s.topic }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ s.client }} · {{ fmtDate(s.shoot_date, { weekday: 'short', month: 'short', day: 'numeric' }) }}
                                        {{ fmtTime(s.scheduled_start) }}
                                    </div>
                                </Link>
                            </li>
                        </ul>
                    </Panel>
                    <Panel v-for="c in targets" :key="c.client" :title="`${c.client} · monthly targets`">
                        <div class="space-y-4">
                            <TargetBar v-for="row in c.progress" :key="row.id" :row="row" compact />
                        </div>
                    </Panel>
                    <Panel v-if="feedback.length" title="Founder feedback">
                        <ul class="space-y-3 text-sm">
                            <li v-for="(f, i) in feedback" :key="i">
                                <p>{{ f.body }}</p>
                                <p class="text-xs text-muted-foreground">{{ f.by }} · {{ fmtDateTime(f.at) }}</p>
                            </li>
                        </ul>
                    </Panel>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
