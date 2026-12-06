<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import Field from '@/components/lp/Field.vue';
import Modal from '@/components/lp/Modal.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import TargetBar, { type ProgressRow } from '@/components/lp/TargetBar.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, humanize, inputClass, num } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { History, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    client: any;
    accounts: { id: number; platform: string; handle: string; label: string | null; display: string }[];
    team: number[];
    portalUsers: { id: number; name: string; email: string }[];
    agreements: any[];
    periods: { id: number; label: string; status: string }[];
    period: { id: number; label: string; status: string; scheduled_hours: number } | null;
    progress: (ProgressRow & { id: number })[];
    shoots: any[];
    staff: { id: number; name: string; job_roles: string[] | null }[];
    options: any;
}>();

const active = computed(() => props.agreements.find((a) => a.is_active));

// ---- Agreement editor: always saves a NEW version
const editing = ref(false);
const blankItem = () => ({
    service_type: 'social_media_management',
    label: '',
    unit: 'posts',
    min_quantity: null as number | null,
    max_quantity: null as number | null,
    social_account_id: null as number | null,
    content_format: null as string | null,
    assigned_user_id: null as number | null,
    counting_rule: '',
    requires_approval: true,
    revision_policy: '',
    rollover_allowed: false,
});
const agreementForm = useForm({
    effective_from: new Date().toISOString().slice(0, 10),
    notes: '',
    items: [] as ReturnType<typeof blankItem>[],
});
const startEdit = () => {
    agreementForm.items = active.value ? active.value.items.map((i: any) => ({ ...blankItem(), ...i })) : [blankItem()];
    agreementForm.notes = active.value?.notes ?? '';
    agreementForm.effective_from = props.period?.id ? new Date().toISOString().slice(0, 10) : new Date().toISOString().slice(0, 10);
    editing.value = true;
};
const saveAgreement = () =>
    agreementForm.post(route('admin.clients.agreements.store', props.client.id), { onSuccess: () => (editing.value = false), preserveScroll: true });

// ---- Profile
const profileOpen = ref(false);
const profile = useForm({ ...props.client });
const saveProfile = () =>
    profile.put(route('admin.clients.update', props.client.id), { onSuccess: () => (profileOpen.value = false), preserveScroll: true });

// ---- Accounts
const accountForm = useForm({ platform: 'instagram', handle: '', label: '' });
const addAccount = () =>
    accountForm.post(route('admin.clients.accounts.store', props.client.id), { onSuccess: () => accountForm.reset(), preserveScroll: true });
const removeAccount = (id: number) => router.delete(route('admin.clients.accounts.destroy', [props.client.id, id]), { preserveScroll: true });

// ---- Team
const teamForm = useForm({ user_ids: [...props.team] });
const saveTeam = () => teamForm.put(route('admin.clients.team', props.client.id), { preserveScroll: true });

// ---- Target adjustment (founder-approved exceptions, audited)
const adjusting = ref<ProgressRow | null>(null);
const adjustForm = useForm({ adjustment: 0, adjustment_note: '', rollover_quantity: null as number | null });
const openAdjust = (row: ProgressRow) => {
    adjusting.value = row;
    adjustForm.adjustment = row.adjustment ?? 0;
    adjustForm.rollover_quantity = row.rollover ?? 0;
    adjustForm.adjustment_note = row.adjustment_note ?? '';
};
const saveAdjust = () =>
    adjustForm.put(route('admin.targets.update', adjusting.value!.id), { onSuccess: () => (adjusting.value = null), preserveScroll: true });

const approveShoot = (id: number) => router.post(route('admin.shoots.approve', id), {}, { preserveScroll: true });
const switchPeriod = (e: Event) => router.get(route('admin.clients.show', props.client.id), { period: (e.target as HTMLSelectElement).value });
const openPeriod = () => router.post(route('admin.clients.periods.store', props.client.id));
</script>

<template>
    <Head :title="client.name" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Clients', href: '/admin/clients' },
            { title: client.name, href: '#' },
        ]"
    >
        <div class="space-y-6">
            <PageHeader
                :title="client.name"
                :description="`${client.contact_name ?? ''} ${client.contact_email ? '· ' + client.contact_email : ''} · billing day ${client.billing_day}`"
            >
                <select v-if="periods.length" :value="period?.id" :class="inputClass" class="w-auto" @change="switchPeriod">
                    <option v-for="p in periods" :key="p.id" :value="p.id">{{ p.label }}{{ p.status === 'closed' ? ' (closed)' : '' }}</option>
                </select>
                <Button variant="outline" @click="profileOpen = true"><Pencil class="size-4" /> Profile</Button>
            </PageHeader>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <Panel
                        :title="period ? `Delivery · ${period.label}` : 'Delivery'"
                        :description="period?.scheduled_hours ? `${num(period.scheduled_hours)} h scheduled (not yet counted)` : undefined"
                    >
                        <div v-if="progress.length" class="grid gap-5 sm:grid-cols-2">
                            <div v-for="row in progress" :key="row.id" class="group relative">
                                <TargetBar :row="row" />
                                <button
                                    class="absolute -right-1 -top-1 hidden rounded bg-muted p-1 text-muted-foreground group-hover:block"
                                    title="Adjust target"
                                    @click="openAdjust(row)"
                                >
                                    <Pencil class="size-3" />
                                </button>
                            </div>
                        </div>
                        <div v-else class="space-y-3">
                            <EmptyState text="No billing period yet." />
                            <Button v-if="active" variant="outline" @click="openPeriod">Open current period</Button>
                        </div>
                    </Panel>

                    <Panel
                        title="Agreement"
                        :description="
                            active
                                ? `Version ${active.version} · effective ${fmtDate(active.effective_from, { dateStyle: 'medium' })}`
                                : 'Not configured'
                        "
                    >
                        <template #actions>
                            <Button v-if="!editing" size="sm" @click="startEdit"
                                ><Pencil class="size-4" /> {{ active ? 'Change agreement' : 'Configure agreement' }}</Button
                            >
                        </template>

                        <div v-if="!editing">
                            <table v-if="active" class="w-full text-sm">
                                <thead class="text-left text-xs uppercase text-muted-foreground">
                                    <tr>
                                        <th class="py-1">Service</th>
                                        <th>Target</th>
                                        <th class="hidden sm:table-cell">Account</th>
                                        <th class="hidden md:table-cell">Assigned</th>
                                        <th class="hidden md:table-cell">Rollover</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <tr v-for="(i, k) in active.items" :key="k">
                                        <td class="py-2">
                                            <div class="font-medium">{{ i.label }}</div>
                                            <div class="text-xs text-muted-foreground">
                                                {{ humanize(i.service_type) }}{{ i.counting_rule ? ' · ' + i.counting_rule : '' }}
                                            </div>
                                        </td>
                                        <td class="tabular-nums">
                                            <template v-if="i.min_quantity === null && i.max_quantity === null">Unlimited</template>
                                            <template v-else
                                                >{{ num(i.min_quantity)
                                                }}{{ i.max_quantity !== i.min_quantity ? '–' + num(i.max_quantity) : '' }}</template
                                            >
                                            {{ i.unit }}
                                        </td>
                                        <td class="hidden sm:table-cell">
                                            {{ i.account ?? '—'
                                            }}<span v-if="i.content_format" class="text-xs text-muted-foreground">
                                                · {{ humanize(i.content_format) }}</span
                                            >
                                        </td>
                                        <td class="hidden md:table-cell">{{ i.assignee ?? '—' }}</td>
                                        <td class="hidden md:table-cell">{{ i.rollover_allowed ? 'Allowed' : 'No' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <EmptyState v-else text="Add services, quantities and accounts. Packages are fully configurable." />
                            <details v-if="agreements.length > 1" class="mt-4 text-sm">
                                <summary class="flex cursor-pointer items-center gap-1 text-muted-foreground">
                                    <History class="size-4" /> Version history
                                </summary>
                                <ul class="mt-2 space-y-1">
                                    <li v-for="a in agreements" :key="a.id" class="flex justify-between rounded bg-muted/50 px-3 py-1.5">
                                        <span>v{{ a.version }} · {{ a.items.length }} services {{ a.notes ? '· ' + a.notes : '' }}</span>
                                        <span class="text-muted-foreground">{{ a.effective_from }} → {{ a.effective_to ?? 'current' }}</span>
                                    </li>
                                </ul>
                            </details>
                        </div>

                        <form v-else class="space-y-4" @submit.prevent="saveAgreement">
                            <p class="rounded-md bg-lemon-50 p-3 text-xs text-lemon-900 dark:bg-lemon-900/20 dark:text-lemon-200">
                                Saving creates a new version. Closed months keep their original targets. The open period updates only if the new
                                version starts on or before its first day.
                            </p>
                            <div
                                v-for="(item, idx) in agreementForm.items"
                                :key="idx"
                                class="relative grid gap-3 rounded-lg border p-3 sm:grid-cols-6"
                            >
                                <button
                                    type="button"
                                    class="absolute right-2 top-2 text-muted-foreground hover:text-red-600"
                                    @click="agreementForm.items.splice(idx, 1)"
                                >
                                    <X class="size-4" />
                                </button>
                                <Field label="Label" class="sm:col-span-2" :error="(agreementForm.errors as any)[`items.${idx}.label`]"
                                    ><input v-model="item.label" :class="inputClass" required placeholder="e.g. Video edits"
                                /></Field>
                                <Field label="Service" class="sm:col-span-2">
                                    <select v-model="item.service_type" :class="inputClass">
                                        <option v-for="s in options.serviceTypes" :key="s" :value="s">{{ humanize(s) }}</option>
                                    </select>
                                </Field>
                                <Field label="Unit" class="sm:col-span-2">
                                    <select v-model="item.unit" :class="inputClass">
                                        <option v-for="u in options.units" :key="u" :value="u">{{ humanize(u) }}</option>
                                    </select>
                                </Field>
                                <Field label="Min" hint="Blank both = unlimited"
                                    ><input v-model.number="item.min_quantity" type="number" step="0.5" min="0" :class="inputClass"
                                /></Field>
                                <Field label="Max / target" :error="(agreementForm.errors as any)[`items.${idx}.max_quantity`]"
                                    ><input v-model.number="item.max_quantity" type="number" step="0.5" min="0" :class="inputClass"
                                /></Field>
                                <Field label="Account" class="sm:col-span-2">
                                    <select v-model="item.social_account_id" :class="inputClass">
                                        <option :value="null">— Any / not account-based</option>
                                        <option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.display }}</option>
                                    </select>
                                </Field>
                                <Field label="Format" class="sm:col-span-2">
                                    <select v-model="item.content_format" :class="inputClass">
                                        <option :value="null">Any</option>
                                        <option v-for="f in options.formats" :key="f" :value="f">{{ humanize(f) }}</option>
                                    </select>
                                </Field>
                                <Field label="Assigned to" class="sm:col-span-2">
                                    <select v-model="item.assigned_user_id" :class="inputClass">
                                        <option :value="null">—</option>
                                        <option v-for="s in staff" :key="s.id" :value="s.id">{{ s.name }}</option>
                                    </select>
                                </Field>
                                <Field label="Counting rule" class="sm:col-span-2"
                                    ><input v-model="item.counting_rule" :class="inputClass" placeholder="e.g. counts at client approval"
                                /></Field>
                                <Field label="Revision policy" class="sm:col-span-2"
                                    ><input v-model="item.revision_policy" :class="inputClass" placeholder="e.g. 2 rounds included"
                                /></Field>
                                <div class="flex flex-col justify-end gap-1 text-sm sm:col-span-2">
                                    <label class="flex items-center gap-2"
                                        ><input v-model="item.rollover_allowed" type="checkbox" /> Unused quantity rolls over</label
                                    >
                                    <label class="flex items-center gap-2"
                                        ><input v-model="item.requires_approval" type="checkbox" /> Requires client approval</label
                                    >
                                </div>
                            </div>
                            <Button type="button" variant="outline" size="sm" @click="agreementForm.items.push(blankItem())"
                                ><Plus class="size-4" /> Add service</Button
                            >
                            <div class="grid gap-3 sm:grid-cols-2">
                                <Field label="Effective from" :error="agreementForm.errors.effective_from"
                                    ><input v-model="agreementForm.effective_from" type="date" :class="inputClass" required
                                /></Field>
                                <Field label="Notes"><input v-model="agreementForm.notes" :class="inputClass" placeholder="What changed?" /></Field>
                            </div>
                            <div class="flex gap-2">
                                <Button :disabled="agreementForm.processing">Save as version {{ (agreements[0]?.version ?? 0) + 1 }}</Button>
                                <Button type="button" variant="ghost" @click="editing = false">Cancel</Button>
                            </div>
                        </form>
                    </Panel>

                    <Panel title="Shoots this period" flush>
                        <ul class="divide-y">
                            <li v-for="s in shoots" :key="s.id" class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                                <Link :href="route('work.shoots.show', s.id)" class="min-w-0">
                                    <div class="font-medium">{{ s.reference }} · {{ s.topic }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ fmtDate(s.shoot_date) }} · {{ s.creator }} ·
                                        {{
                                            s.actual_hours
                                                ? num(s.actual_hours) + ' h actual'
                                                : s.scheduled_hours
                                                  ? num(s.scheduled_hours) + ' h scheduled'
                                                  : ''
                                        }}
                                    </div>
                                </Link>
                                <div class="flex items-center gap-2">
                                    <StatusBadge :status="s.status" />
                                    <Button v-if="s.status === 'logged'" size="sm" @click="approveShoot(s.id)"
                                        >Approve {{ num(s.actual_hours) }} h</Button
                                    >
                                </div>
                            </li>
                            <li v-if="!shoots.length" class="px-4 py-4 text-sm text-muted-foreground">No shoots in this period.</li>
                        </ul>
                    </Panel>
                </div>

                <div class="space-y-6">
                    <Panel title="Managed accounts">
                        <ul class="mb-3 space-y-2 text-sm">
                            <li v-for="a in accounts" :key="a.id" class="flex items-center justify-between rounded-md bg-muted/50 px-3 py-2">
                                <span>{{ a.display }}</span>
                                <button class="text-muted-foreground hover:text-red-600" @click="removeAccount(a.id)">
                                    <Trash2 class="size-4" />
                                </button>
                            </li>
                        </ul>
                        <form class="grid grid-cols-2 gap-2" @submit.prevent="addAccount">
                            <select v-model="accountForm.platform" :class="inputClass">
                                <option v-for="p in options.platforms" :key="p" :value="p">{{ humanize(p) }}</option>
                            </select>
                            <input v-model="accountForm.handle" :class="inputClass" placeholder="@handle" required />
                            <input v-model="accountForm.label" :class="inputClass" class="col-span-2" placeholder="Label (optional)" />
                            <Button size="sm" variant="outline" class="col-span-2" :disabled="accountForm.processing"
                                ><Plus class="size-4" /> Add account</Button
                            >
                        </form>
                    </Panel>

                    <Panel title="Assigned team">
                        <div class="space-y-2 text-sm">
                            <label v-for="s in staff" :key="s.id" class="flex items-center gap-2">
                                <input v-model="teamForm.user_ids" type="checkbox" :value="s.id" />
                                <span>{{ s.name }}</span>
                                <span class="text-xs text-muted-foreground">{{ (s.job_roles ?? []).map(humanize).join(', ') }}</span>
                            </label>
                        </div>
                        <Button size="sm" class="mt-3" :disabled="teamForm.processing || !teamForm.isDirty" @click="saveTeam">Save team</Button>
                    </Panel>

                    <Panel title="Client portal users">
                        <ul class="space-y-1 text-sm">
                            <li v-for="u in portalUsers" :key="u.id">
                                {{ u.name }} <span class="text-muted-foreground">· {{ u.email }}</span>
                            </li>
                        </ul>
                        <p v-if="!portalUsers.length" class="text-sm text-muted-foreground">No portal access yet.</p>
                        <Link :href="route('admin.team.index')" class="mt-2 inline-block text-sm underline">Create portal login →</Link>
                    </Panel>

                    <Panel v-if="client.internal_notes" title="Internal notes">
                        <p class="whitespace-pre-line text-sm">{{ client.internal_notes }}</p>
                    </Panel>
                </div>
            </div>
        </div>

        <Modal v-model:open="profileOpen" title="Client profile">
            <form class="grid gap-3" @submit.prevent="saveProfile">
                <Field label="Name" :error="profile.errors.name"><input v-model="profile.name" :class="inputClass" /></Field>
                <div class="grid grid-cols-2 gap-3">
                    <Field label="Contact name"><input v-model="profile.contact_name" :class="inputClass" /></Field>
                    <Field label="Contact email"><input v-model="profile.contact_email" :class="inputClass" /></Field>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <Field label="Billing day"><input v-model="profile.billing_day" type="number" min="1" max="28" :class="inputClass" /></Field>
                    <Field label="Status"
                        ><select v-model="profile.status" :class="inputClass">
                            <option value="active">Active</option>
                            <option value="archived">Archived</option>
                        </select></Field
                    >
                </div>
                <Field label="Internal notes" hint="Never shown to the client.">
                    <textarea v-model="profile.internal_notes" rows="4" :class="inputClass" />
                </Field>
                <Button :disabled="profile.processing">Save</Button>
            </form>
        </Modal>

        <Modal :open="!!adjusting" title="Adjust target" :description="adjusting?.label" @update:open="(v) => !v && (adjusting = null)">
            <form class="grid gap-3" @submit.prevent="saveAdjust">
                <Field label="Adjustment (+/−)" hint="Founder-approved change for this period only."
                    ><input v-model.number="adjustForm.adjustment" type="number" step="0.5" :class="inputClass"
                /></Field>
                <Field label="Rollover from previous period"
                    ><input v-model.number="adjustForm.rollover_quantity" type="number" step="0.5" min="0" :class="inputClass"
                /></Field>
                <Field label="Reason (logged)" :error="adjustForm.errors.adjustment_note"
                    ><input v-model="adjustForm.adjustment_note" :class="inputClass" required
                /></Field>
                <Button :disabled="adjustForm.processing">Save adjustment</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
