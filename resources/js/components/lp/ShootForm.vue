<script setup lang="ts">
import Field from '@/components/lp/Field.vue';
import { Button } from '@/components/ui/button';
import { inputClass, toTimeInput } from '@/lib/format';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

// Mobile-first shoot form: schedule a shoot, or log what actually happened in one entry.
const props = defineProps<{
    shoot?: any;
    clients?: { id: number; name: string }[];
    creators?: { id: number; name: string }[];
    mode: 'schedule' | 'log';
}>();
const emit = defineEmits<{ saved: [] }>();

const s = props.shoot ?? {};
const form = useForm({
    client_id: s.client_id ?? props.clients?.[0]?.id ?? null,
    creator_id: s.creator_id ?? null,
    shoot_date: s.shoot_date ?? new Date().toISOString().slice(0, 10),
    location: s.location ?? '',
    topic: s.topic ?? '',
    objective: s.objective ?? '',
    scheduled_start: toTimeInput(s.scheduled_start),
    scheduled_end: toTimeInput(s.scheduled_end),
    actual_start: toTimeInput(s.actual_start),
    actual_end: toTimeInput(s.actual_end),
    content_description: s.content_description ?? '',
    photos_delivered: s.photos_delivered ?? 0,
    remaining_editing: s.remaining_editing ?? '',
    media_link: s.media_link ?? '',
    internal_notes: s.internal_notes ?? '',
    planned_edits: 0,
    log: props.mode === 'log',
});

const duration = computed(() => {
    if (!form.actual_start || !form.actual_end) return null;
    const [h1, m1] = form.actual_start.split(':').map(Number);
    const [h2, m2] = form.actual_end.split(':').map(Number);
    const mins = h2 * 60 + m2 - (h1 * 60 + m1);
    return mins > 0 ? (mins / 60).toFixed(2).replace(/\.?0+$/, '') : null;
});

const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => emit('saved') };
    props.shoot?.id ? form.put(route('work.shoots.update', props.shoot.id), opts) : form.post(route('work.shoots.store'), opts);
};
</script>

<template>
    <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
        <template v-if="!shoot?.id">
            <Field label="Client" :error="form.errors.client_id">
                <select v-model="form.client_id" :class="inputClass" required>
                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </Field>
            <Field label="Content creator">
                <select v-model="form.creator_id" :class="inputClass">
                    <option :value="null">Me</option>
                    <option v-for="c in creators" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </Field>
        </template>
        <Field label="Shoot date" :error="form.errors.shoot_date"><input v-model="form.shoot_date" type="date" :class="inputClass" required /></Field>
        <Field label="Location"><input v-model="form.location" :class="inputClass" /></Field>
        <Field label="Topic" class="sm:col-span-2" :error="form.errors.topic"
            ><input v-model="form.topic" :class="inputClass" required placeholder="e.g. Product content shoot"
        /></Field>
        <Field label="Objective" class="sm:col-span-2"><textarea v-model="form.objective" rows="2" :class="inputClass" /></Field>
        <Field label="Scheduled start"><input v-model="form.scheduled_start" type="time" :class="inputClass" /></Field>
        <Field label="Scheduled end" :error="form.errors.scheduled_end"><input v-model="form.scheduled_end" type="time" :class="inputClass" /></Field>

        <div class="rounded-lg border border-lemon-300 bg-lemon-50 p-3 dark:bg-lemon-900/10 sm:col-span-2">
            <div class="mb-2 flex items-center justify-between text-sm font-medium">
                <span>Actual shoot</span>
                <span v-if="duration" class="rounded-full bg-ink px-2 py-0.5 text-xs text-lemon-300">{{ duration }} h</span>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <Field label="Actual start"><input v-model="form.actual_start" type="time" :class="inputClass" /></Field>
                <Field label="Actual end" :error="form.errors.actual_end"><input v-model="form.actual_end" type="time" :class="inputClass" /></Field>
            </div>
            <p class="mt-2 text-xs text-muted-foreground">Hours count against the allowance only after the founder approves the log.</p>
        </div>

        <Field label="Captured content" class="sm:col-span-2">
            <textarea v-model="form.content_description" rows="3" :class="inputClass" placeholder="Scenes, products, looks…" />
        </Field>
        <Field label="Photos delivered"><input v-model.number="form.photos_delivered" type="number" min="0" :class="inputClass" /></Field>
        <Field label="Footage link" :error="form.errors.media_link"
            ><input v-model="form.media_link" type="url" :class="inputClass" placeholder="Drive / Dropbox URL"
        /></Field>
        <Field label="Remaining editing" class="sm:col-span-2"><textarea v-model="form.remaining_editing" rows="2" :class="inputClass" /></Field>
        <Field label="Create editing tasks" hint="Planned edits from this shoot, assigned to the creator."
            ><input v-model.number="form.planned_edits" type="number" min="0" max="20" :class="inputClass"
        /></Field>
        <Field label="Internal notes" hint="Hidden from client."><textarea v-model="form.internal_notes" rows="2" :class="inputClass" /></Field>
        <label class="flex items-center gap-2 text-sm sm:col-span-2"
            ><input v-model="form.log" type="checkbox" /> Submit log for approval (needs actual times)</label
        >
        <div class="sm:col-span-2">
            <Button class="w-full sm:w-auto" :disabled="form.processing">{{
                shoot?.id ? 'Save shoot' : form.log ? 'Log shoot' : 'Schedule shoot'
            }}</Button>
        </div>
    </form>
</template>
