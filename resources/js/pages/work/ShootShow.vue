<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import Field from '@/components/lp/Field.vue';
import Modal from '@/components/lp/Modal.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import Panel from '@/components/lp/Panel.vue';
import ShootForm from '@/components/lp/ShootForm.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDate, fmtDateTime, fmtTime, humanize, inputClass, num } from '@/lib/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ExternalLink, Pencil, Plus, Send } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ shoot: any; assets: any[]; feedback: any[]; options: any }>();
const isFounder = computed(() => (usePage().props as any).auth.user.role === 'founder');
const editing = ref(false);
const addingAsset = ref(false);

const assetForm = useForm({
    client_id: props.shoot.client_id,
    shoot_id: props.shoot.id,
    parent_asset_id: null as number | null,
    kind: 'edited_video',
    title: '',
    url: '',
    preview_url: '',
    internal_notes: '',
    submit: true,
});
const saveAsset = () =>
    assetForm.post(route('work.assets.store'), {
        preserveScroll: true,
        onSuccess: () => {
            addingAsset.value = false;
            assetForm.reset('title', 'url', 'preview_url', 'internal_notes', 'parent_asset_id');
        },
    });
const submitAsset = (id: number) => router.put(route('work.assets.update', id), { status: 'internal_review' }, { preserveScroll: true });
const approve = () => router.post(route('admin.shoots.approve', props.shoot.id), {}, { preserveScroll: true });

const comment = useForm({ subject_type: 'shoot', subject_id: props.shoot.id, body: '' });
const addComment = () => comment.post(route('feedback.store'), { preserveScroll: true, onSuccess: () => comment.reset('body') });
const locked = computed(() => props.shoot.status === 'approved' && !isFounder.value);
</script>

<template>
    <Head :title="shoot.reference" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Shoots', href: '/work/shoots' },
            { title: shoot.reference, href: '#' },
        ]"
    >
        <div class="space-y-6">
            <PageHeader
                :eyebrow="shoot.reference"
                :title="shoot.topic"
                :description="`${shoot.client} · ${fmtDate(shoot.shoot_date, { dateStyle: 'full' })} · ${shoot.location ?? ''}`"
            >
                <StatusBadge :status="shoot.status" />
                <Button v-if="isFounder && shoot.status === 'logged'" @click="approve">Approve {{ num(shoot.actual_hours) }} h</Button>
                <Button v-if="!locked" variant="outline" @click="editing = true"
                    ><Pencil class="size-4" /> {{ shoot.status === 'scheduled' ? 'Log shoot' : 'Edit' }}</Button
                >
            </PageHeader>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    <Panel title="Shoot log">
                        <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="text-xs text-muted-foreground">Creator</dt>
                                <dd>{{ shoot.creator ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Scheduled</dt>
                                <dd>{{ shoot.scheduled_start ? fmtTime(shoot.scheduled_start) + '–' + fmtTime(shoot.scheduled_end) : '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Actual</dt>
                                <dd>{{ shoot.actual_start ? fmtTime(shoot.actual_start) + '–' + fmtTime(shoot.actual_end) : '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Duration</dt>
                                <dd class="font-semibold">{{ shoot.actual_hours ? num(shoot.actual_hours) + ' h' : '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted-foreground">Photos</dt>
                                <dd>{{ shoot.photos_delivered }}</dd>
                            </div>
                            <div class="col-span-3">
                                <dt class="text-xs text-muted-foreground">Footage</dt>
                                <dd>
                                    <a v-if="shoot.media_link" :href="shoot.media_link" target="_blank" rel="noopener" class="underline">{{
                                        shoot.media_link
                                    }}</a
                                    ><span v-else>—</span>
                                </dd>
                            </div>
                        </dl>
                        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <div class="text-xs text-muted-foreground">Objective</div>
                                <p class="whitespace-pre-line">{{ shoot.objective || '—' }}</p>
                            </div>
                            <div>
                                <div class="text-xs text-muted-foreground">Captured content</div>
                                <p class="whitespace-pre-line">{{ shoot.content_description || '—' }}</p>
                            </div>
                            <div>
                                <div class="text-xs text-muted-foreground">Remaining editing</div>
                                <p class="whitespace-pre-line">{{ shoot.remaining_editing || '—' }}</p>
                            </div>
                            <div v-if="shoot.internal_notes">
                                <div class="text-xs text-muted-foreground">🔒 Internal notes</div>
                                <p class="whitespace-pre-line">{{ shoot.internal_notes }}</p>
                            </div>
                        </div>
                    </Panel>

                    <Panel title="Assets from this shoot" description="Raw clips, photo sets and edits linked back to their source." flush>
                        <template #actions
                            ><Button size="sm" variant="outline" @click="addingAsset = true"><Plus class="size-4" /> Add asset</Button></template
                        >
                        <ul class="divide-y">
                            <li v-for="a in assets" :key="a.id" class="px-4 py-3 text-sm">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium">{{ a.title }}</span>
                                    <span class="text-xs text-muted-foreground">{{ humanize(a.kind) }}</span>
                                    <span v-if="a.is_revision" class="rounded bg-muted px-1.5 text-xs">Revision</span>
                                    <StatusBadge :status="a.status" />
                                    <a v-if="a.url" :href="a.url" target="_blank" rel="noopener" class="text-muted-foreground"
                                        ><ExternalLink class="size-4"
                                    /></a>
                                    <Button
                                        v-if="a.status === 'draft' || a.status === 'changes_requested'"
                                        size="sm"
                                        variant="ghost"
                                        class="ml-auto"
                                        @click="submitAsset(a.id)"
                                        ><Send class="size-4" /> Submit for review</Button
                                    >
                                </div>
                                <div v-if="a.publications.length" class="mt-1 text-xs text-muted-foreground">
                                    Published to: {{ a.publications.map((p: any) => p.account + ' (' + humanize(p.format) + ')').join(', ') }}
                                </div>
                            </li>
                            <li v-if="!assets.length" class="p-4"><EmptyState text="No assets linked yet." /></li>
                        </ul>
                    </Panel>
                </div>

                <Panel title="Internal comments">
                    <ul class="mb-3 space-y-3 text-sm">
                        <li v-for="(f, i) in feedback" :key="i">
                            <p>{{ f.body }}</p>
                            <p class="text-xs text-muted-foreground">{{ f.by }} · {{ fmtDateTime(f.at) }}</p>
                        </li>
                        <li v-if="!feedback.length" class="text-muted-foreground">No comments yet.</li>
                    </ul>
                    <form class="grid gap-2" @submit.prevent="addComment">
                        <textarea v-model="comment.body" rows="2" :class="inputClass" placeholder="Add a comment (team only)" required />
                        <Button size="sm" :disabled="comment.processing">Comment</Button>
                    </form>
                </Panel>
            </div>
        </div>

        <Modal v-model:open="editing" :title="shoot.status === 'scheduled' ? 'Log shoot' : 'Edit shoot'" wide>
            <p v-if="shoot.status === 'approved'" class="mb-3 rounded bg-amber-50 p-2 text-xs text-amber-900">
                This shoot is approved. Your correction is recorded in the activity log.
            </p>
            <ShootForm :shoot="shoot" :mode="shoot.status === 'scheduled' ? 'log' : 'schedule'" @saved="editing = false" />
        </Modal>

        <Modal v-model:open="addingAsset" title="Add asset">
            <form class="grid gap-3" @submit.prevent="saveAsset">
                <Field label="Type"
                    ><select v-model="assetForm.kind" :class="inputClass">
                        <option v-for="k in options.assetKinds" :key="k" :value="k">{{ humanize(k) }}</option>
                    </select></Field
                >
                <Field label="Title" :error="assetForm.errors.title"><input v-model="assetForm.title" :class="inputClass" required /></Field>
                <Field label="File link" :error="assetForm.errors.url"
                    ><input v-model="assetForm.url" type="url" :class="inputClass" placeholder="https://"
                /></Field>
                <Field label="Revision of" hint="Revisions never count as additional edits.">
                    <select v-model="assetForm.parent_asset_id" :class="inputClass">
                        <option :value="null">— Original</option>
                        <option v-for="a in assets" :key="a.id" :value="a.id">{{ a.title }}</option>
                    </select>
                </Field>
                <Field label="Internal notes"><textarea v-model="assetForm.internal_notes" rows="2" :class="inputClass" /></Field>
                <label class="flex items-center gap-2 text-sm"
                    ><input v-model="assetForm.submit" type="checkbox" /> Submit for internal review now</label
                >
                <Button :disabled="assetForm.processing">Add asset</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
