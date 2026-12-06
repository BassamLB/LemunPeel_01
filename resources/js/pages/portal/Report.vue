<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { fmtDate, humanize, num, targetText } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

defineProps<{
    client: any;
    period: any;
    progress: any[];
    shootVisits: number;
    photos: number;
    shoots: any[];
    byAccount: any[];
    deliveredVideos: any[];
    outstanding: any[];
    requests: any[];
    scheduledHours: number;
}>();
const print = () => window.print();
const statusOf = (r: any) => (r.unlimited ? 'Delivered' : r.remaining_to_min > 0 ? 'Outstanding' : 'Completed');
</script>

<template>
    <Head :title="`Report · ${period.label}`" />
    <div class="min-h-screen bg-muted/40 py-6 print:bg-white print:py-0">
        <div class="mx-auto mb-4 flex max-w-3xl justify-between px-4 print:hidden">
            <Button as-child variant="ghost"
                ><Link :href="route('portal.overview', { period: period.id })"><ArrowLeft class="size-4" /> Back</Link></Button
            >
            <Button @click="print"><Printer class="size-4" /> Save as PDF</Button>
        </div>
        <article class="mx-auto max-w-3xl space-y-8 bg-white p-10 text-[13px] text-ink shadow-sm print:max-w-none print:p-0 print:shadow-none">
            <header class="flex items-start justify-between border-b-4 border-lemon-400 pb-4">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-widest text-lemon-700">Monthly report</div>
                    <h1 class="font-display text-3xl font-semibold">{{ client.name }}</h1>
                    <p class="text-sm text-neutral-500">{{ period.label }}{{ period.status === 'open' ? ' · in progress' : '' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <AppLogoIcon class="size-8" /><span class="font-display text-lg font-semibold">Lemun Peel</span>
                </div>
            </header>

            <section>
                <h2 class="mb-2 font-display text-lg font-semibold">Contracted vs delivered</h2>
                <table class="w-full">
                    <thead class="border-b text-left text-xs uppercase text-neutral-500">
                        <tr>
                            <th class="py-1">Service</th>
                            <th>Delivered / agreed</th>
                            <th>Remaining</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="r in progress" :key="r.id">
                            <td class="py-1.5">
                                {{ r.label
                                }}<span v-if="r.adjustment" class="text-xs text-neutral-500">
                                    (adjusted {{ r.adjustment > 0 ? '+' : '' }}{{ num(r.adjustment) }}: {{ r.adjustment_note }})</span
                                >
                            </td>
                            <td class="tabular-nums">{{ targetText(r) }} {{ r.unit }}</td>
                            <td class="tabular-nums">{{ r.unlimited ? '—' : num(r.remaining) }}</td>
                            <td>{{ statusOf(r) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="grid grid-cols-3 gap-4">
                <div class="rounded border p-3">
                    <div class="text-xs text-neutral-500">Shoot visits</div>
                    <div class="font-display text-2xl">{{ shootVisits }}</div>
                </div>
                <div class="rounded border p-3">
                    <div class="text-xs text-neutral-500">Edited videos delivered</div>
                    <div class="font-display text-2xl">{{ deliveredVideos.length }}</div>
                </div>
                <div class="rounded border p-3">
                    <div class="text-xs text-neutral-500">Photographs delivered</div>
                    <div class="font-display text-2xl">{{ photos }}</div>
                </div>
            </section>

            <section>
                <h2 class="mb-2 font-display text-lg font-semibold">Shoots</h2>
                <table class="w-full">
                    <tbody class="divide-y">
                        <tr v-for="s in shoots.filter((s) => s.status === 'approved')" :key="s.id">
                            <td class="py-1.5">{{ fmtDate(s.shoot_date) }}</td>
                            <td>{{ s.reference }}</td>
                            <td>{{ s.topic }}</td>
                            <td class="text-right tabular-nums">{{ num(s.actual_hours) }} h</td>
                            <td class="text-right tabular-nums">{{ s.photos_delivered }} photos</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section>
                <h2 class="mb-2 font-display text-lg font-semibold">Publications by account</h2>
                <table class="w-full">
                    <thead class="border-b text-left text-xs uppercase text-neutral-500">
                        <tr>
                            <th class="py-1">Account</th>
                            <th class="text-right">Posts</th>
                            <th class="text-right">Stories</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="a in byAccount" :key="a.account">
                            <td class="py-1.5">{{ a.account }}</td>
                            <td class="text-right">{{ a.posts }}</td>
                            <td class="text-right">{{ a.stories }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section v-if="outstanding.length || requests.length">
                <h2 class="mb-2 font-display text-lg font-semibold">Pending & additional work</h2>
                <ul class="list-disc space-y-1 pl-5">
                    <li v-for="a in outstanding" :key="'o' + a.id">Awaiting your approval: {{ a.title }}</li>
                    <li v-for="r in requests" :key="'r' + r.id">Additional request ({{ humanize(r.type) }}): {{ humanize(r.classification) }}</li>
                </ul>
            </section>

            <footer class="border-t pt-3 text-xs text-neutral-500">
                Generated {{ fmtDate(new Date().toISOString(), { dateStyle: 'medium' }) }} by the Lemun Peel platform. Figures reflect approved
                records only.
            </footer>
        </article>
    </div>
</template>
