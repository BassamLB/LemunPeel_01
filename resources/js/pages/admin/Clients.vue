<script setup lang="ts">
import Field from '@/components/lp/Field.vue';
import Modal from '@/components/lp/Modal.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { inputClass } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ clients: any[] }>();
const open = ref(false);
const form = useForm({ name: '', contact_name: '', contact_email: '', billing_day: 1 });
const submit = () => form.post(route('admin.clients.store'), { onSuccess: () => (open.value = false) });
</script>

<template>
    <Head title="Clients" />
    <AppLayout :breadcrumbs="[{ title: 'Clients', href: '/admin/clients' }]">
        <div class="space-y-6">
            <PageHeader title="Clients" description="Profiles, agreements, managed accounts and teams.">
                <Button @click="open = true"><Plus class="size-4" /> New client</Button>
            </PageHeader>

            <div class="overflow-hidden rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left text-xs uppercase tracking-wide text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2">Client</th>
                            <th class="hidden px-4 py-2 sm:table-cell">Agreement</th>
                            <th class="hidden px-4 py-2 md:table-cell">Accounts</th>
                            <th class="hidden px-4 py-2 md:table-cell">Team</th>
                            <th class="hidden px-4 py-2 md:table-cell">Portal users</th>
                            <th class="px-4 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="c in clients" :key="c.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3">
                                <Link :href="route('admin.clients.show', c.id)" class="font-medium hover:underline">{{ c.name }}</Link>
                                <div class="text-xs text-muted-foreground">{{ c.contact_name }}</div>
                            </td>
                            <td class="hidden px-4 py-3 sm:table-cell">{{ c.agreement_version ? 'v' + c.agreement_version : '—' }}</td>
                            <td class="hidden px-4 py-3 md:table-cell">{{ c.accounts }}</td>
                            <td class="hidden px-4 py-3 md:table-cell">{{ c.team }}</td>
                            <td class="hidden px-4 py-3 md:table-cell">{{ c.portal_users }}</td>
                            <td class="px-4 py-3"><StatusBadge :status="c.status === 'active' ? 'approved' : 'draft'" :label="c.status" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal v-model:open="open" title="New client" description="You'll configure the agreement and accounts next.">
            <form class="grid gap-4" @submit.prevent="submit">
                <Field label="Client name" :error="form.errors.name"><input v-model="form.name" :class="inputClass" required /></Field>
                <div class="grid grid-cols-2 gap-3">
                    <Field label="Contact name"><input v-model="form.contact_name" :class="inputClass" /></Field>
                    <Field label="Contact email" :error="form.errors.contact_email"
                        ><input v-model="form.contact_email" type="email" :class="inputClass"
                    /></Field>
                </div>
                <Field label="Billing day" hint="Day of the month each period starts (1–28)." :error="form.errors.billing_day">
                    <input v-model="form.billing_day" type="number" min="1" max="28" :class="inputClass" />
                </Field>
                <Button :disabled="form.processing">Create client</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
