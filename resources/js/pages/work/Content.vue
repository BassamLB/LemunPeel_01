<script setup lang="ts">
import EmptyState from '@/components/lp/EmptyState.vue';
import Field from '@/components/lp/Field.vue';
import Modal from '@/components/lp/Modal.vue';
import MonthCalendar from '@/components/lp/MonthCalendar.vue';
import PageHeader from '@/components/lp/PageHeader.vue';
import StatusBadge from '@/components/lp/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { fmtDateTime, humanize, inputClass, toLocalInput } from '@/lib/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, Plus, Send } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ assets: any[]; publications: any[]; shoots: any[]; clients: any[]; filters: any; options: any }>();
const tab = ref<'publications' | 'calendar' | 'assets'>(props.filters.tab ?? 'publications');
const setClient = (e: Event) =>
    router.get(
        route('work.content.index'),
        { client: (e.target as HTMLSelectElement).value || undefined, tab: tab.value },
        { preserveState: true, replace: true },
    );

// --- Publication
const pubOpen = ref(false);
const pubId = ref<number | null>(null);
const blankPub = () => ({
    client_id: props.filters.client ?? props.clients[0]?.id ?? null,
    social_account_id: null as number | null,
    asset_id: null as number | null,
    format: 'feed_post',
    caption: '',
    preview_url: '',
    work_performed: '',
    campaign: '',
    scheduled_at: '',
    published_at: '',
    status: 'planned',
    live_link: '',
    cross_post_account_ids: [] as number[],
});
const pub = useForm(blankPub());
const accounts = computed(() => props.clients.find((c) => c.id === pub.client_id)?.accounts ?? []);
const clientAssets = computed(() => props.assets.filter((a) => a.client_id === pub.client_id && !a.is_revision));
const newPub = () => {
    pubId.value = null;
    Object.assign(pub, blankPub());
    pub.clearErrors();
    pubOpen.value = true;
};
const editPub = (p: any) => {
    pubId.value = p.id;
    Object.assign(pub, {
        ...blankPub(),
        ...p,
        caption: p.caption ?? '',
        preview_url: p.preview_url ?? '',
        work_performed: p.work_performed ?? '',
        campaign: p.campaign ?? '',
        live_link: p.live_link ?? '',
        scheduled_at: toLocalInput(p.scheduled_at),
        published_at: toLocalInput(p.published_at),
        cross_post_account_ids: [],
    });
    pubOpen.value = true;
};
const savePub = () => {
    const opts = { preserveScroll: true, onSuccess: () => (pubOpen.value = false) };
    pubId.value ? pub.put(route('work.publications.update', pubId.value), opts) : pub.post(route('work.publications.store'), opts);
};

// --- Asset
const assetOpen = ref(false);
const asset = useForm({
    client_id: props.filters.client ?? props.clients[0]?.id ?? null,
    shoot_id: null as number | null,
    parent_asset_id: null as number | null,
    kind: 'design',
    title: '',
    url: '',
    preview_url: '',
    internal_notes: '',
    submit: true,
});
const saveAsset = () =>
    asset.post(route('work.assets.store'), {
        preserveScroll: true,
        onSuccess: () => {
            assetOpen.value = false;
            asset.reset('title', 'url', 'preview_url', 'internal_notes', 'parent_asset_id', 'shoot_id');
        },
    });
const submitAsset = (id: number) => router.put(route('work.assets.update', id), { status: 'internal_review' }, { preserveScroll: true });

const calItems = computed(() => props.publications.map((p) => ({ ...p, date: p.published_at ?? p.scheduled_at })));
const platformTone: Record<string, string> = {
    instagram: 'bg-pink-100 text-pink-900',
    tiktok: 'bg-slate-200 text-slate-900',
    facebook: 'bg-blue-100 text-blue-900',
};
</script>

<template>
    <Head title="Content & publishing" />
    <AppLayout :breadcrumbs="[{ title: 'Content & publishing', href: '/work/content' }]">
        <div class="space-y-5">
            <PageHeader title="Content & publishing" description="Log publications and stories with live links, and submit assets for review.">
                <select :value="filters.client ?? ''" :class="inputClass" class="w-auto" @change="setClient">
                    <option value="">All my clients</option>
                    <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <Button variant="outline" @click="assetOpen = true"><Plus class="size-4" /> Asset</Button>
                <Button @click="newPub"><Plus class="size-4" /> Publication</Button>
            </PageHeader>

            <div class="flex gap-1 border-b">
                <button
                    v-for="t in ['publications', 'calendar', 'assets'] as const"
                    :key="t"
                    class="-mb-px border-b-2 px-3 py-2 text-sm capitalize"
                    :class="tab === t ? 'border-lemon-500 font-medium' : 'border-transparent text-muted-foreground'"
                    @click="tab = t"
                >
                    {{ t }}
                </button>
            </div>

            <div v-if="tab === 'publications'" class="overflow-hidden rounded-xl border bg-card">
                <ul class="divide-y">
                    <li
                        v-for="p in publications"
                        :key="p.id"
                        class="flex cursor-pointer flex-wrap items-center gap-3 px-4 py-3 text-sm hover:bg-muted/30"
                        @click="editPub(p)"
                    >
                        <span class="rounded px-1.5 py-0.5 text-xs" :class="platformTone[p.platform] ?? 'bg-muted'">{{ humanize(p.format) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate">{{ p.caption || p.asset_title || 'Untitled publication' }}</div>
                            <div class="text-xs text-muted-foreground">
                                {{ p.client }} · {{ p.account }} · {{ fmtDateTime(p.published_at ?? p.scheduled_at)
                                }}{{ p.asset_title ? ' · from ' + p.asset_title : '' }}
                            </div>
                        </div>
                        <a v-if="p.live_link" :href="p.live_link" target="_blank" rel="noopener" class="text-muted-foreground" @click.stop
                            ><ExternalLink class="size-4"
                        /></a>
                        <StatusBadge :status="p.status" />
                    </li>
                    <li v-if="!publications.length" class="p-4"><EmptyState text="No publications logged yet." /></li>
                </ul>
            </div>

            <MonthCalendar v-else-if="tab === 'calendar'" :items="calItems">
                <template #default="{ item }">
                    <button
                        class="block w-full truncate rounded px-1 text-left"
                        :class="
                            item.status === 'published'
                                ? 'bg-emerald-100 text-emerald-900'
                                : item.status === 'scheduled'
                                  ? 'bg-indigo-100 text-indigo-900'
                                  : 'bg-muted'
                        "
                        @click="editPub(item)"
                    >
                        {{ humanize(item.format) }} · {{ item.account?.split(' · ')[0] }}
                    </button>
                </template>
            </MonthCalendar>

            <div v-else class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="a in assets" :key="a.id" class="rounded-xl border bg-card p-4 text-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div class="font-medium">{{ a.title }}</div>
                        <StatusBadge :status="a.status" />
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">
                        {{ a.client }} · {{ humanize(a.kind) }}{{ a.shoot_reference ? ' · ' + a.shoot_reference : ''
                        }}{{ a.is_revision ? ' · revision' : '' }}
                    </div>
                    <div class="mt-1 text-xs text-muted-foreground">Used in {{ a.publications_count }} publication(s)</div>
                    <div class="mt-3 flex gap-2">
                        <a v-if="a.url" :href="a.url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs underline"
                            >Open <ExternalLink class="size-3"
                        /></a>
                        <button
                            v-if="a.status === 'draft' || a.status === 'changes_requested'"
                            class="ml-auto inline-flex items-center gap-1 text-xs font-medium"
                            @click="submitAsset(a.id)"
                        >
                            <Send class="size-3" /> Submit
                        </button>
                    </div>
                </div>
                <EmptyState v-if="!assets.length" text="No assets yet." />
            </div>
        </div>

        <Modal
            v-model:open="pubOpen"
            :title="pubId ? 'Edit publication' : 'Log publication'"
            description="Each account counts separately. Cross-posts link to the same asset, so edit counts never double."
            wide
        >
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="savePub">
                <Field v-if="!pubId" label="Client"
                    ><select v-model="pub.client_id" :class="inputClass" @change="pub.social_account_id = null">
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select></Field
                >
                <Field label="Account" :error="pub.errors.social_account_id"
                    ><select v-model="pub.social_account_id" :class="inputClass" required>
                        <option v-for="a in accounts" :key="a.id" :value="a.id">{{ a.display }}</option>
                    </select></Field
                >
                <Field label="Format"
                    ><select v-model="pub.format" :class="inputClass">
                        <option v-for="f in options.formats" :key="f" :value="f">{{ humanize(f) }}</option>
                    </select></Field
                >
                <Field label="Status"
                    ><select v-model="pub.status" :class="inputClass">
                        <option value="planned">Planned</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="published">Published</option>
                    </select></Field
                >
                <Field label="Scheduled for"><input v-model="pub.scheduled_at" type="datetime-local" :class="inputClass" /></Field>
                <Field label="Published at" hint="Defaults to now when marked published."
                    ><input v-model="pub.published_at" type="datetime-local" :class="inputClass"
                /></Field>
                <Field label="Source asset" class="sm:col-span-2"
                    ><select v-model="pub.asset_id" :class="inputClass">
                        <option :value="null">—</option>
                        <option v-for="a in clientAssets" :key="a.id" :value="a.id">{{ a.title }}</option>
                    </select></Field
                >
                <Field label="Final caption" class="sm:col-span-2"><textarea v-model="pub.caption" rows="3" :class="inputClass" /></Field>
                <Field label="Work performed" class="sm:col-span-2" hint="Design, retouching, editing, copywriting…"
                    ><input v-model="pub.work_performed" :class="inputClass"
                /></Field>
                <Field label="Live link" :error="pub.errors.live_link"
                    ><input v-model="pub.live_link" type="url" :class="inputClass" placeholder="https://"
                /></Field>
                <Field label="Preview image URL" :error="pub.errors.preview_url"
                    ><input v-model="pub.preview_url" type="url" :class="inputClass"
                /></Field>
                <Field label="Campaign / event"><input v-model="pub.campaign" :class="inputClass" /></Field>
                <div v-if="!pubId && accounts.length > 1" class="grid gap-1 text-sm sm:col-span-2">
                    <span class="font-medium">Also cross-post to</span>
                    <label v-for="a in accounts.filter((x: any) => x.id !== pub.social_account_id)" :key="a.id" class="flex items-center gap-2"
                        ><input v-model="pub.cross_post_account_ids" type="checkbox" :value="a.id" /> {{ a.display }}</label
                    >
                </div>
                <div class="sm:col-span-2"><Button :disabled="pub.processing">Save</Button></div>
            </form>
        </Modal>

        <Modal v-model:open="assetOpen" title="Add asset">
            <form class="grid gap-3" @submit.prevent="saveAsset">
                <Field label="Client"
                    ><select v-model="asset.client_id" :class="inputClass">
                        <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select></Field
                >
                <Field label="Type"
                    ><select v-model="asset.kind" :class="inputClass">
                        <option v-for="k in options.assetKinds" :key="k" :value="k">{{ humanize(k) }}</option>
                    </select></Field
                >
                <Field label="Title" :error="asset.errors.title"><input v-model="asset.title" :class="inputClass" required /></Field>
                <Field label="Source shoot"
                    ><select v-model="asset.shoot_id" :class="inputClass">
                        <option :value="null">—</option>
                        <option v-for="s in shoots.filter((s) => s.client_id === asset.client_id)" :key="s.id" :value="s.id">
                            {{ s.reference }} · {{ s.topic }}
                        </option>
                    </select></Field
                >
                <Field label="Revision of"
                    ><select v-model="asset.parent_asset_id" :class="inputClass">
                        <option :value="null">— Original</option>
                        <option v-for="a in assets.filter((a) => a.client_id === asset.client_id)" :key="a.id" :value="a.id">{{ a.title }}</option>
                    </select></Field
                >
                <Field label="File link" :error="asset.errors.url"><input v-model="asset.url" type="url" :class="inputClass" /></Field>
                <label class="flex items-center gap-2 text-sm"><input v-model="asset.submit" type="checkbox" /> Submit for internal review now</label>
                <Button :disabled="asset.processing">Add asset</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
