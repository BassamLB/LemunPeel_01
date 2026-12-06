<script setup lang="ts">
import PageHeader from '@/components/lp/PageHeader.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDateTime } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ logs: { data: any[]; links: { url: string | null; label: string; active: boolean }[] } }>();
</script>

<template>
    <Head title="Activity log" />
    <AppLayout :breadcrumbs="[{ title: 'Activity log', href: '/admin/activity' }]">
        <div class="space-y-6">
            <PageHeader title="Activity log" description="Every approval, correction and change, with who did it and when." />
            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <tbody class="divide-y">
                        <tr v-for="l in logs.data" :key="l.id">
                            <td class="whitespace-nowrap px-4 py-2 text-xs text-muted-foreground">{{ fmtDateTime(l.at) }}</td>
                            <td class="px-4 py-2">{{ l.user ?? 'System' }}</td>
                            <td class="px-4 py-2 font-mono text-xs">{{ l.action }}</td>
                            <td class="px-4 py-2 text-muted-foreground">{{ l.subject }}</td>
                            <td class="hidden max-w-sm truncate px-4 py-2 font-mono text-xs text-muted-foreground lg:table-cell">
                                {{ l.changes ? JSON.stringify(l.changes) : '' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap gap-1">
                <template v-for="(link, i) in logs.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="rounded border px-3 py-1 text-sm"
                        :class="link.active && 'bg-ink text-lemon-300'"
                        v-html="link.label"
                    />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
