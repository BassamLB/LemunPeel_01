<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import Field from '@/components/lp/Field.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, humanize, inputClass } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';

defineProps<{ requests: any[]; types: string[] }>();
const form = useForm({ type: 'extra_shoot', description: '', desired_date: '' });
const submit = () => form.post(route('portal.requests.store'), { preserveScroll: true, onSuccess: () => form.reset() });
const clientLabel: Record<string, string> = {
    new: 'Received',
    included: 'Included in agreement',
    additional_charge: 'Additional charge',
    pending_discussion: 'Let’s discuss',
    approved: 'Approved',
    declined: 'Declined',
};
</script>

<template>
    <Head title="Requests" />
    <AppLayout :breadcrumbs="[{ title: 'Requests', href: '/portal/requests' }]">
        <div class="grid gap-6 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <PageHeader
                    title="Request something extra"
                    description="Additional shoots, event coverage, urgent posts or extra edits. We'll confirm scope before starting."
                />
                <form class="mt-4 grid gap-3 rounded-xl border bg-card p-4" @submit.prevent="submit">
                    <Field label="Type"
                        ><select v-model="form.type" :class="inputClass">
                            <option v-for="t in types" :key="t" :value="t">{{ humanize(t) }}</option>
                        </select></Field
                    >
                    <Field label="Details" :error="form.errors.description">
                        <textarea v-model="form.description" rows="5" :class="inputClass" required />
                    </Field>
                    <Field label="Needed by (optional)" :error="form.errors.desired_date"
                        ><input v-model="form.desired_date" type="date" :class="inputClass"
                    /></Field>
                    <Button :disabled="form.processing">Send request</Button>
                </form>
            </div>
            <div class="lg:col-span-3">
                <Panel title="Your requests" flush>
                    <ul class="divide-y">
                        <li v-for="r in requests" :key="r.id" class="px-4 py-3 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ humanize(r.type) }}</span>
                                <StatusBadge :status="r.classification" :label="clientLabel[r.classification]" />
                            </div>
                            <p class="mt-1 whitespace-pre-line text-muted-foreground">{{ r.description }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Sent {{ fmtDate(r.created_at) }}{{ r.desired_date ? ' · needed by ' + fmtDate(r.desired_date) : '' }}
                            </p>
                        </li>
                        <li v-if="!requests.length" class="p-4"><EmptyState text="No requests yet." /></li>
                    </ul>
                </Panel>
            </div>
        </div>
    </AppLayout>
</template>
