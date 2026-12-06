<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import Modal from '@/components/lp/Modal.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import ShootForm from '@/components/lp/ShootForm.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtTime, num } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ shoots: any[]; allowances: any[]; clients: any[]; creators: any[] }>();
const open = ref(new URLSearchParams(window.location.search).has('new'));
</script>

<template>
    <Head title="Shoots" />
    <AppLayout :breadcrumbs="[{ title: 'Shoots', href: '/work/shoots' }]">
        <div class="space-y-6">
            <PageHeader title="Shoots" description="Schedule shoots and log actual time, content and footage.">
                <Button @click="open = true"><Plus class="size-4" /> New shoot</Button>
            </PageHeader>

            <div v-if="allowances.length" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="a in allowances" :key="a.client" class="rounded-xl border bg-card p-4">
                    <div class="text-xs font-medium uppercase tracking-wide text-muted-foreground">{{ a.client }} · shooting hours</div>
                    <div class="mt-1 font-display text-3xl font-semibold tabular-nums">
                        {{ num(a.used) }} <span class="text-lg text-muted-foreground">/ {{ num(a.max) }}</span>
                    </div>
                    <div class="text-xs text-muted-foreground">{{ num(a.remaining) }} hours remaining · {{ num(a.scheduled) }} h scheduled</div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border bg-card">
                <ul class="divide-y">
                    <li v-for="s in shoots" :key="s.id">
                        <Link :href="route('work.shoots.show', s.id)" class="flex items-center gap-4 px-4 py-3 hover:bg-muted/40">
                            <div class="w-12 shrink-0 text-center">
                                <div class="text-xs uppercase text-muted-foreground">{{ fmtDate(s.shoot_date, { month: 'short' }) }}</div>
                                <div class="font-display text-xl font-semibold">{{ fmtDate(s.shoot_date, { day: 'numeric' }) }}</div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium">{{ s.topic }}</div>
                                <div class="text-xs text-muted-foreground">
                                    {{ s.reference }} · {{ s.client }} · {{ s.creator
                                    }}{{ s.scheduled_start ? ' · ' + fmtTime(s.scheduled_start) : '' }}
                                </div>
                            </div>
                            <div class="text-right text-sm tabular-nums">{{ s.actual_hours ? num(s.actual_hours) + ' h' : '' }}</div>
                            <StatusBadge :status="s.status" />
                        </Link>
                    </li>
                    <li v-if="!shoots.length" class="p-4"><EmptyState text="No shoots yet." /></li>
                </ul>
            </div>
        </div>
        <Modal v-model:open="open" title="New shoot" description="Schedule ahead, or log a shoot that already happened." wide>
            <ShootForm mode="schedule" :clients="clients" :creators="creators" @saved="open = false" />
        </Modal>
    </AppLayout>
</template>
