<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import Field from '@/components/lp/Field.vue';
import Modal from '@/components/lp/Modal.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDateTime, humanize, inputClass, toLocalInput } from '@/lib/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Columns3, List, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ tasks: any[]; filters: any; clients: any[]; staff: { id: number; name: string }[]; options: any }>();
const isFounder = computed(() => (usePage().props as any).auth.user.role === 'founder');
const view = ref<'list' | 'board'>(props.filters.view ?? 'list');
const search = ref(props.filters.search ?? '');

const applyFilters = (patch: Record<string, any>) =>
    router.get(
        route('work.tasks.index'),
        { ...props.filters, search: search.value || undefined, ...patch },
        { preserveState: true, preserveScroll: true, replace: true },
    );

const statusKeys = computed(() => Object.keys(props.options.taskStatuses));
const byStatus = computed(() => Object.fromEntries(statusKeys.value.map((s) => [s, props.tasks.filter((t) => t.status === s)])));
const setStatus = (t: any, status: string) => router.put(route('work.tasks.update', t.id), { status }, { preserveScroll: true });

// Create / edit
const open = ref(false);
const editingId = ref<number | null>(null);
const blank = () => ({
    title: '',
    description: '',
    client_id: null as number | null,
    service_type: null as string | null,
    assigned_user_id: null as number | null,
    priority: 'normal',
    start_at: '',
    due_at: '',
    estimated_minutes: null as number | null,
    status: 'todo',
    internal_notes: '',
    reference_link: '',
});
const form = useForm(blank());
const openNew = () => {
    editingId.value = null;
    form.defaults(blank());
    form.reset();
    open.value = true;
};
const openEdit = (t: any) => {
    editingId.value = t.id;
    Object.assign(form, {
        ...blank(),
        ...t,
        start_at: toLocalInput(t.start_at),
        due_at: toLocalInput(t.due_at),
        description: t.description ?? '',
        internal_notes: t.internal_notes ?? '',
        reference_link: t.reference_link ?? '',
    });
    open.value = true;
};
const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => (open.value = false) };
    editingId.value ? form.put(route('work.tasks.update', editingId.value), opts) : form.post(route('work.tasks.store'), opts);
};
const priorityDot: Record<string, string> = { low: 'bg-slate-300', normal: 'bg-sky-400', high: 'bg-amber-500', urgent: 'bg-red-500' };
</script>

<template>
    <Head title="Tasks" />
    <AppLayout :breadcrumbs="[{ title: 'Tasks', href: '/work/tasks' }]">
        <div class="space-y-5">
            <PageHeader title="Tasks" :description="isFounder ? 'All team tasks. Filter by person or client.' : 'Your assigned tasks.'">
                <div class="flex rounded-md border p-0.5">
                    <button class="rounded p-1.5" :class="view === 'list' && 'bg-muted'" title="List" @click="view = 'list'">
                        <List class="size-4" />
                    </button>
                    <button class="rounded p-1.5" :class="view === 'board' && 'bg-muted'" title="Board" @click="view = 'board'">
                        <Columns3 class="size-4" />
                    </button>
                </div>
                <Button @click="openNew"><Plus class="size-4" /> New task</Button>
            </PageHeader>

            <div class="flex flex-wrap gap-2">
                <input v-model="search" :class="inputClass" class="w-56" placeholder="Search tasks…" @keyup.enter="applyFilters({})" />
                <select
                    v-if="isFounder"
                    :value="filters.assignee ?? ''"
                    :class="inputClass"
                    class="w-auto"
                    @change="applyFilters({ assignee: ($event.target as HTMLSelectElement).value || undefined })"
                >
                    <option value="">Everyone</option>
                    <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
                <select
                    :value="filters.client ?? ''"
                    :class="inputClass"
                    class="w-auto"
                    @change="applyFilters({ client: ($event.target as HTMLSelectElement).value || undefined })"
                >
                    <option value="">All clients</option>
                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <label class="flex items-center gap-2 text-sm"
                    ><input
                        type="checkbox"
                        :checked="!!filters.show_completed"
                        @change="applyFilters({ show_completed: ($event.target as HTMLInputElement).checked ? 1 : undefined })"
                    />
                    Show all completed</label
                >
            </div>

            <div v-if="view === 'list'" class="overflow-hidden rounded-xl border bg-card">
                <ul class="divide-y">
                    <li v-for="t in tasks" :key="t.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <span class="size-2 shrink-0 rounded-full" :class="priorityDot[t.priority]" :title="t.priority" />
                        <button class="min-w-0 flex-1 text-left" @click="openEdit(t)">
                            <div class="truncate text-sm font-medium" :class="t.status === 'completed' && 'text-muted-foreground line-through'">
                                {{ t.title }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{ t.client ?? 'Internal' }}{{ isFounder && t.assignee ? ' · ' + t.assignee : '' }} · due {{ fmtDateTime(t.due_at) }}
                                <span v-if="t.overdue" class="font-medium text-red-600">· overdue</span>
                                <span v-if="t.shoot_reference"> · {{ t.shoot_reference }}</span>
                            </div>
                        </button>
                        <select
                            :value="t.status"
                            class="rounded-md border bg-background px-2 py-1 text-xs"
                            @change="setStatus(t, ($event.target as HTMLSelectElement).value)"
                        >
                            <option v-for="(label, key) in options.taskStatuses" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </li>
                    <li v-if="!tasks.length" class="p-4"><EmptyState text="No tasks match these filters." /></li>
                </ul>
            </div>

            <div v-else class="flex gap-3 overflow-x-auto pb-4">
                <div v-for="(label, key) in options.taskStatuses" :key="key" class="w-64 shrink-0 rounded-xl bg-muted/50 p-2">
                    <div class="mb-2 flex items-center justify-between px-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        <span>{{ label }}</span
                        ><span>{{ byStatus[key]?.length ?? 0 }}</span>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="t in byStatus[key]"
                            :key="t.id"
                            class="cursor-pointer rounded-lg border bg-card p-3 text-sm shadow-sm"
                            @click="openEdit(t)"
                        >
                            <div class="flex items-start gap-2">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="priorityDot[t.priority]" />
                                <span class="font-medium">{{ t.title }}</span>
                            </div>
                            <div class="mt-1 text-xs text-muted-foreground">{{ t.client }} · {{ fmtDateTime(t.due_at) }}</div>
                            <div v-if="isFounder" class="mt-1 text-xs">{{ t.assignee }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal v-model:open="open" :title="editingId ? 'Edit task' : 'New task'" wide>
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Field label="Task" class="sm:col-span-2" :error="form.errors.title"
                    ><input v-model="form.title" :class="inputClass" required
                /></Field>
                <Field label="Client">
                    <select v-model="form.client_id" :class="inputClass">
                        <option :value="null">Internal</option>
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </Field>
                <Field label="Service">
                    <select v-model="form.service_type" :class="inputClass">
                        <option :value="null">—</option>
                        <option v-for="s in options.serviceTypes" :key="s" :value="s">{{ humanize(s) }}</option>
                    </select>
                </Field>
                <Field v-if="isFounder" label="Assigned to">
                    <select v-model="form.assigned_user_id" :class="inputClass">
                        <option :value="null">Me</option>
                        <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </Field>
                <Field label="Priority">
                    <select v-model="form.priority" :class="inputClass">
                        <option v-for="p in options.priorities" :key="p" :value="p">{{ humanize(p) }}</option>
                    </select>
                </Field>
                <Field label="Start (optional)" hint="Time-blocked tasks get a calendar block."
                    ><input v-model="form.start_at" type="datetime-local" :class="inputClass"
                /></Field>
                <Field label="Deadline" :error="form.errors.due_at"><input v-model="form.due_at" type="datetime-local" :class="inputClass" /></Field>
                <Field label="Estimated minutes"><input v-model.number="form.estimated_minutes" type="number" min="0" :class="inputClass" /></Field>
                <Field label="Status">
                    <select v-model="form.status" :class="inputClass">
                        <option v-for="(label, key) in options.taskStatuses" :key="key" :value="key">{{ label }}</option>
                    </select>
                </Field>
                <Field label="Description" class="sm:col-span-2"><textarea v-model="form.description" rows="3" :class="inputClass" /></Field>
                <Field label="Reference link" class="sm:col-span-2" :error="form.errors.reference_link"
                    ><input v-model="form.reference_link" type="url" :class="inputClass" placeholder="https://"
                /></Field>
                <Field label="Internal notes" hint="Never visible to clients." class="sm:col-span-2">
                    <textarea v-model="form.internal_notes" rows="2" :class="inputClass" />
                </Field>
                <div class="sm:col-span-2">
                    <Button :disabled="form.processing">{{ editingId ? 'Save changes' : 'Create task' }}</Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
