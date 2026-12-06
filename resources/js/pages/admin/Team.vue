<script setup lang="ts">
import Field from '@/components/lp/Field.vue';
import Modal from '@/components/lp/Modal.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { humanize, inputClass } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ users: any[]; clients: { id: number; name: string }[]; options: any }>();
const open = ref(false);
const form = useForm({ name: '', email: '', role: 'employee', job_roles: [] as string[], client_id: null as number | null, password: '' });
const submit = () =>
    form.post(route('admin.team.store'), {
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });

const groups = computed(() => [
    { title: 'Team', rows: props.users.filter((u) => u.role !== 'client') },
    { title: 'Client portal logins', rows: props.users.filter((u) => u.role === 'client') },
]);
</script>

<template>
    <Head title="Team & access" />
    <AppLayout :breadcrumbs="[{ title: 'Team', href: '/admin/team' }]">
        <div class="space-y-6">
            <PageHeader title="Team & access" description="Create employee accounts and client portal logins. Employees can hold several roles.">
                <Button @click="open = true"><Plus class="size-4" /> New account</Button>
            </PageHeader>

            <div v-for="g in groups" :key="g.title" class="overflow-hidden rounded-xl border bg-card">
                <div class="border-b px-4 py-3 text-sm font-semibold uppercase tracking-wide text-muted-foreground">{{ g.title }}</div>
                <table class="w-full text-sm">
                    <tbody class="divide-y">
                        <tr v-for="u in g.rows" :key="u.id">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ u.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ u.email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded bg-muted px-2 py-0.5 text-xs capitalize">{{ u.role }}</span>
                                <span v-for="r in u.job_roles" :key="r" class="ml-1 rounded bg-lemon-100 px-2 py-0.5 text-xs text-ink">{{
                                    humanize(r)
                                }}</span>
                            </td>
                            <td class="hidden px-4 py-3 text-muted-foreground md:table-cell">
                                {{ u.role === 'client' ? u.client : u.clients.join(', ') || '—' }}
                            </td>
                            <td v-if="u.role !== 'client'" class="hidden px-4 py-3 text-right tabular-nums text-muted-foreground sm:table-cell">
                                {{ u.open_tasks }} open · {{ u.completed_month }} completed this month
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Modal v-model:open="open" title="New account" description="A temporary password is shown once after creating the account.">
            <form class="grid gap-3" @submit.prevent="submit">
                <Field label="Name" :error="form.errors.name"><input v-model="form.name" :class="inputClass" required /></Field>
                <Field label="Email" :error="form.errors.email"><input v-model="form.email" type="email" :class="inputClass" required /></Field>
                <Field label="Access level">
                    <select v-model="form.role" :class="inputClass">
                        <option value="employee">Employee</option>
                        <option value="client">Client portal</option>
                        <option value="founder">Founder / administrator</option>
                    </select>
                </Field>
                <Field v-if="form.role === 'client'" label="Client" :error="form.errors.client_id">
                    <select v-model="form.client_id" :class="inputClass" required>
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </Field>
                <div v-if="form.role === 'employee'" class="grid gap-1.5 text-sm">
                    <span class="font-medium">Roles</span>
                    <div class="grid grid-cols-2 gap-1">
                        <label v-for="r in options.jobRoles" :key="r" class="flex items-center gap-2"
                            ><input v-model="form.job_roles" type="checkbox" :value="r" /> {{ humanize(r) }}</label
                        >
                    </div>
                </div>
                <Field label="Password (optional)" hint="Leave blank to generate one." :error="form.errors.password"
                    ><input v-model="form.password" type="text" :class="inputClass"
                /></Field>
                <Button :disabled="form.processing">Create account</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
