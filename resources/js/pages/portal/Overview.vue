<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatCard from '@/components/lp/StatCard.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import TargetBar from '@/components/lp/TargetBar.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtTime, inputClass, num, targetText } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { FileText } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ client: any; periods: { id: number; label: string }[]; summary: any; pendingApprovals: number; upcoming: any[] }>();

const hours = computed(() => props.summary?.progress.find((r: any) => r.unit === 'hours'));
const videos = computed(() => props.summary?.progress.find((r: any) => r.unit === 'videos'));
const social = computed(() => props.summary?.progress.filter((r: any) => ['posts', 'stories', 'calendars'].includes(r.unit)) ?? []);
const others = computed(
    () => props.summary?.progress.filter((r: any) => !['hours', 'videos', 'photos', 'posts', 'stories', 'calendars'].includes(r.unit)) ?? [],
);

// Production activity: one row per approved shoot with its delivered edits/photos.
const activity = computed(() =>
    (props.summary?.shoots ?? [])
        .filter((s: any) => s.status === 'approved')
        .map((s: any) => ({
            ...s,
            edits: props.summary.deliveredVideos.filter((v: any) => v.shoot_id === s.id).length,
        })),
);
const switchPeriod = (e: Event) => router.get(route('portal.overview'), { period: (e.target as HTMLSelectElement).value });
</script>

<template>
    <Head title="This month" />
    <AppLayout :breadcrumbs="[{ title: 'This month', href: '/portal' }]">
        <div v-if="summary" class="space-y-6">
            <PageHeader
                :eyebrow="client.name"
                title="Monthly overview"
                :description="`What was agreed, what's delivered and what remains · ${summary.period.label}`"
            >
                <select :value="summary.period.id" :class="inputClass" class="w-auto" @change="switchPeriod">
                    <option v-for="p in periods" :key="p.id" :value="p.id">{{ p.label }}</option>
                </select>
                <Button as-child variant="outline"
                    ><Link :href="route('portal.reports.show', summary.period.id)"><FileText class="size-4" /> Report</Link></Button
                >
            </PageHeader>

            <Link
                v-if="pendingApprovals"
                :href="route('portal.approvals.index')"
                class="flex items-center justify-between rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <span
                    ><strong>{{ pendingApprovals }}</strong> item(s) are waiting for your approval.</span
                >
                <span class="font-medium">Review →</span>
            </Link>

            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatCard
                    v-if="hours"
                    label="Shooting hours"
                    :value="targetText(hours)"
                    :sub="`${num(hours.remaining)} hours remaining${summary.scheduledHours ? ' · ' + num(summary.scheduledHours) + ' h scheduled' : ''}`"
                    tone="lemon"
                />
                <StatCard
                    v-if="videos"
                    label="Edited videos"
                    :value="targetText(videos)"
                    :sub="`${num(videos.remaining_to_min)} to minimum · ${num(videos.remaining)} to upper target`"
                />
                <StatCard label="Shoot visits" :value="summary.shootVisits" sub="Completed this month" />
                <StatCard label="Photographs delivered" :value="summary.photos" sub="Unlimited allowance" />
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                <div class="space-y-6 lg:col-span-3">
                    <Panel v-if="social.length" title="Social media activity">
                        <div class="space-y-5"><TargetBar v-for="row in social" :key="row.id" :row="row" /></div>
                    </Panel>
                    <Panel v-if="others.length" title="Other services">
                        <div class="space-y-5"><TargetBar v-for="row in others" :key="row.id" :row="row" /></div>
                    </Panel>
                    <Panel title="Recent production activity" flush>
                        <ul class="divide-y">
                            <li v-for="s in activity" :key="s.id">
                                <Link :href="route('portal.shoots.show', s.reference)" class="flex items-center gap-4 px-4 py-3 hover:bg-muted/40">
                                    <div class="w-14 shrink-0 text-sm text-muted-foreground">{{ fmtDate(s.shoot_date) }}</div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-medium">{{ s.topic }}</div>
                                        <div class="text-xs text-muted-foreground">
                                            {{ s.edits }} edited reel{{ s.edits === 1 ? '' : 's' }} · {{ s.photos_delivered }} photos
                                        </div>
                                    </div>
                                    <div class="font-display text-lg font-semibold tabular-nums">{{ num(s.actual_hours) }}h</div>
                                </Link>
                            </li>
                            <li v-if="!activity.length" class="p-4"><EmptyState text="No completed shoots yet this period." /></li>
                        </ul>
                    </Panel>
                </div>

                <div class="space-y-6 lg:col-span-2">
                    <Panel title="Upcoming shoots" flush>
                        <ul class="divide-y">
                            <li v-for="s in upcoming" :key="s.id" class="px-4 py-3 text-sm">
                                <div class="font-medium">{{ s.topic }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ fmtDate(s.shoot_date, { weekday: 'long', month: 'short', day: 'numeric' }) }}
                                    {{ s.scheduled_start ? '· ' + fmtTime(s.scheduled_start) + '–' + fmtTime(s.scheduled_end) : '' }} ·
                                    {{ s.location }}
                                </div>
                            </li>
                            <li v-if="!upcoming.length" class="px-4 py-4 text-sm text-muted-foreground">Nothing scheduled yet.</li>
                        </ul>
                    </Panel>
                    <Panel title="Publications by account">
                        <table class="w-full text-sm">
                            <thead class="text-left text-xs text-muted-foreground">
                                <tr>
                                    <th class="pb-1">Account</th>
                                    <th class="pb-1 text-right">Posts</th>
                                    <th class="pb-1 text-right">Stories</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="a in summary.byAccount" :key="a.account" class="border-t">
                                    <td class="py-1.5">{{ a.account }}</td>
                                    <td class="text-right tabular-nums">{{ a.posts }}</td>
                                    <td class="text-right tabular-nums">{{ a.stories }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Panel>
                    <Panel title="Latest publications" flush>
                        <ul class="divide-y">
                            <li
                                v-for="p in summary.publications.slice(-6).reverse()"
                                :key="p.id"
                                class="flex items-center justify-between gap-2 px-4 py-2.5 text-sm"
                            >
                                <span class="min-w-0 truncate">{{ p.account?.split(' · ')[0] }} · {{ p.format.replace('_', ' ') }}</span>
                                <a v-if="p.live_link" :href="p.live_link" target="_blank" rel="noopener" class="text-xs underline">View</a>
                                <StatusBadge v-else :status="p.status" />
                            </li>
                        </ul>
                    </Panel>
                </div>
            </div>
        </div>
        <EmptyState v-else text="Your workspace is being set up. Your monthly overview will appear here soon." />
    </AppLayout>
</template>
