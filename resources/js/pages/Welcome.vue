<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    ArrowUpRight,
    Camera,
    Clapperboard,
    Compass,
    Mail,
    Megaphone,
    Menu,
    Newspaper,
    PenTool,
    Sparkles,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const page = usePage<any>();
const user = computed(() => page.props.auth.user);
const success = computed(() => page.props.flash?.success);
const menu = ref(false);

const services = [
    {
        key: 'social_media_management',
        icon: Users,
        title: 'Social media management',
        text: 'Account strategy, content calendars, copywriting, publishing and community care across every platform you run.',
    },
    {
        key: 'content_creation',
        icon: Camera,
        title: 'Content creation',
        text: 'On-location and studio shoots: photography and short-form video built for the feed.',
    },
    {
        key: 'content_editing',
        icon: Clapperboard,
        title: 'Editing',
        text: 'Reels, TikToks and stories cut with rhythm, sound and brand consistency.',
    },
    {
        key: 'creative_direction',
        icon: Compass,
        title: 'Creative direction',
        text: 'Moodboards, visual language and campaign concepts that make a brand recognisable.',
    },
    {
        key: 'campaign_production',
        icon: Sparkles,
        title: 'Campaign production',
        text: 'Launches and seasonal campaigns, from shot lists and casting to delivery.',
    },
    {
        key: 'marketing_management',
        icon: Megaphone,
        title: 'Marketing management',
        text: 'A marketing plan that connects content, paid media and real business goals.',
    },
    { key: 'pr_outreach', icon: Newspaper, title: 'PR & press outreach', text: 'Press releases, media relations and coverage tracking.' },
    { key: 'email_marketing', icon: Mail, title: 'Email marketing', text: 'Campaigns, copy and design that turn followers into customers.' },
    {
        key: 'custom',
        icon: PenTool,
        title: 'Something custom',
        text: 'Tell us what you need. Every package is built around the brand, not a template.',
    },
];

const form = useForm({ name: '', email: '', company: '', phone: '', services: [] as string[], message: '', website: '' });
const submit = () => form.post(route('inquiries.store'), { preserveScroll: true, onSuccess: () => form.reset() });
const field = 'w-full rounded-lg border border-ink/15 bg-white/70 px-4 py-3 text-ink placeholder:text-ink/40 focus:border-ink focus:outline-none';
</script>

<template>
    <Head title="Creative social media & content agency">
        <meta
            name="description"
            content="Lemun Peel is a creative agency for social media management, content creation, editing and brand marketing."
        />
    </Head>

    <div class="min-h-screen bg-[#fffdf3] font-sans text-ink selection:bg-lemon-300">
        <!-- Nav -->
        <header class="sticky top-0 z-30 border-b border-ink/5 bg-[#fffdf3]/85 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4">
                <a href="#top" class="flex items-center gap-2">
                    <AppLogoIcon class="size-9" />
                    <span class="font-display text-xl font-semibold tracking-tight">Lemun Peel</span>
                </a>
                <nav class="hidden items-center gap-8 text-sm md:flex">
                    <a href="#services" class="hover:underline">Services</a>
                    <a href="#approach" class="hover:underline">Approach</a>
                    <a href="#transparency" class="hover:underline">Client portal</a>
                    <a href="#contact" class="hover:underline">Contact</a>
                </nav>
                <div class="hidden items-center gap-3 md:flex">
                    <Link v-if="user" :href="route('dashboard')" class="rounded-full bg-ink px-5 py-2 text-sm font-medium text-lemon-300"
                        >Open workspace</Link
                    >
                    <template v-else>
                        <Link :href="route('login')" class="text-sm hover:underline">Client login</Link>
                        <a href="#contact" class="rounded-full bg-ink px-5 py-2 text-sm font-medium text-lemon-300">Start a project</a>
                    </template>
                </div>
                <button class="md:hidden" aria-label="Menu" @click="menu = !menu"><component :is="menu ? X : Menu" class="size-6" /></button>
            </div>
            <div v-if="menu" class="space-y-3 border-t border-ink/10 px-5 py-4 md:hidden" @click="menu = false">
                <a href="#services" class="block">Services</a>
                <a href="#approach" class="block">Approach</a>
                <a href="#transparency" class="block">Client portal</a>
                <a href="#contact" class="block">Contact</a>
                <Link :href="user ? route('dashboard') : route('login')" class="block font-medium">{{
                    user ? 'Open workspace' : 'Client login'
                }}</Link>
            </div>
        </header>

        <!-- Hero -->
        <section id="top" class="relative overflow-hidden">
            <div class="pointer-events-none absolute -right-40 -top-40 size-[38rem] rounded-full bg-lemon-300/60 blur-3xl" />
            <div class="pointer-events-none absolute -right-10 top-24 hidden lg:block">
                <AppLogoIcon class="size-[26rem] animate-[spin_90s_linear_infinite] opacity-90" />
            </div>
            <div class="relative mx-auto max-w-7xl px-5 pb-24 pt-20 sm:pt-28">
                <p
                    class="mb-6 inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white/60 px-3 py-1 text-xs font-medium uppercase tracking-widest"
                >
                    <span class="size-1.5 rounded-full bg-lemon-500" /> Creative agency · Social · Content · Brand
                </p>
                <h1 class="max-w-4xl font-display text-5xl font-semibold leading-[1.02] tracking-tight sm:text-7xl lg:text-8xl">
                    Fresh content,<br />
                    <span class="relative inline-block">
                        <span class="relative z-10">zero pulp.</span>
                        <span class="absolute inset-x-0 bottom-2 z-0 h-5 bg-lemon-400 sm:bottom-3 sm:h-7" />
                    </span>
                </h1>
                <p class="mt-8 max-w-xl text-lg text-ink/70">
                    Lemun Peel plans, shoots, edits and publishes content for brands that want to be noticed, and shows you exactly what was delivered
                    every month.
                </p>
                <div class="mt-10 flex flex-wrap gap-3">
                    <a href="#contact" class="group inline-flex items-center gap-2 rounded-full bg-ink px-7 py-3.5 font-medium text-lemon-300">
                        Start a project <ArrowRight class="size-4 transition group-hover:translate-x-1" />
                    </a>
                    <a
                        href="#services"
                        class="inline-flex items-center gap-2 rounded-full border border-ink/20 px-7 py-3.5 font-medium hover:bg-white"
                        >What we do</a
                    >
                </div>
            </div>
        </section>

        <!-- Marquee -->
        <div class="overflow-hidden border-y border-ink bg-lemon-400 py-3">
            <div class="flex w-max animate-[marquee_30s_linear_infinite] gap-10 whitespace-nowrap font-display text-2xl font-semibold">
                <template v-for="n in 2" :key="n">
                    <span
                        v-for="w in [
                            'Social media',
                            '✺',
                            'Content creation',
                            '✺',
                            'Reels & TikToks',
                            '✺',
                            'Creative direction',
                            '✺',
                            'Campaigns',
                            '✺',
                            'PR',
                            '✺',
                            'Email',
                            '✺',
                        ]"
                        :key="w + n"
                        >{{ w }}</span
                    >
                </template>
            </div>
        </div>

        <!-- Services -->
        <section id="services" class="mx-auto max-w-7xl px-5 py-24">
            <div class="mb-12 flex flex-col justify-between gap-4 md:flex-row md:items-end">
                <h2 class="max-w-xl font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                    Everything your brand needs to show up, every day.
                </h2>
                <p class="max-w-sm text-ink/60">
                    Pick one service or combine them into a monthly package. Every agreement is configured around your goals.
                </p>
            </div>
            <div class="grid gap-px overflow-hidden rounded-3xl border border-ink/10 bg-ink/10 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="s in services" :key="s.key" class="group bg-[#fffdf3] p-8 transition hover:bg-lemon-100">
                    <component :is="s.icon" class="size-7 text-lemon-600 transition group-hover:text-ink" />
                    <h3 class="mt-6 font-display text-xl font-semibold">{{ s.title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-ink/65">{{ s.text }}</p>
                </div>
            </div>
        </section>

        <!-- Approach -->
        <section id="approach" class="bg-ink py-24 text-[#fffdf3]">
            <div class="mx-auto max-w-7xl px-5">
                <h2 class="max-w-2xl font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                    From shoot to feed, <span class="text-lemon-400">in one squeeze.</span>
                </h2>
                <div class="mt-14 grid gap-10 md:grid-cols-3">
                    <div
                        v-for="(step, i) in [
                            { t: 'Plan', d: 'We agree on services, monthly targets and a content calendar you approve before anything goes live.' },
                            {
                                t: 'Produce',
                                d: 'Our creators shoot and edit. Every shoot is logged: time, location, what was captured and what it became.',
                            },
                            {
                                t: 'Publish & report',
                                d: 'Posts and stories go live with links recorded, and your monthly report builds itself as we work.',
                            },
                        ]"
                        :key="step.t"
                        class="border-t border-lemon-400/40 pt-6"
                    >
                        <div class="font-display text-5xl font-semibold text-lemon-400">0{{ i + 1 }}</div>
                        <h3 class="mt-4 text-xl font-semibold">{{ step.t }}</h3>
                        <p class="mt-2 text-[#fffdf3]/70">{{ step.d }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Transparency -->
        <section id="transparency" class="mx-auto grid max-w-7xl items-center gap-14 px-5 py-24 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-lemon-700">Client portal</p>
                <h2 class="mt-3 font-display text-4xl font-semibold tracking-tight sm:text-5xl">You always know what's done, and what's next.</h2>
                <p class="mt-5 text-lg text-ink/70">
                    Every client gets a private workspace showing agreed targets, delivered work, upcoming shoots and items awaiting approval. No
                    chasing for updates.
                </p>
                <ul class="mt-6 space-y-2 text-ink/80">
                    <li
                        v-for="b in [
                            'Shooting hours used and remaining',
                            'Edited videos and photos delivered',
                            'Posts and stories per account, with live links',
                            'One-tap approvals and change requests',
                            'Monthly reports you can save as PDF',
                        ]"
                        :key="b"
                        class="flex gap-2"
                    >
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-lemon-500" />{{ b }}
                    </li>
                </ul>
            </div>
            <!-- Illustrative portal card (sample figures) -->
            <div class="relative">
                <div class="absolute -inset-4 -rotate-2 rounded-3xl bg-lemon-300" />
                <div class="relative space-y-4 rounded-3xl border border-ink/10 bg-white p-6 shadow-xl">
                    <div class="flex items-center justify-between text-xs uppercase tracking-wide text-ink/50">
                        <span>Sample month</span><span>Illustrative</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-lemon-50 p-4">
                            <div class="text-xs text-ink/50">Shooting hours</div>
                            <div class="font-display text-3xl font-semibold">18.5 <span class="text-base text-ink/40">/ 32</span></div>
                            <div class="text-xs text-ink/50">13.5 hours remaining</div>
                        </div>
                        <div class="rounded-xl bg-neutral-50 p-4">
                            <div class="text-xs text-ink/50">Edited videos</div>
                            <div class="font-display text-3xl font-semibold">6 <span class="text-base text-ink/40">/ 8–10</span></div>
                            <div class="text-xs text-ink/50">2 to minimum</div>
                        </div>
                    </div>
                    <div
                        v-for="row in [
                            { l: 'Instagram · main', u: 9, t: 12 },
                            { l: 'Instagram · studio', u: 6, t: 8 },
                            { l: 'TikTok', u: 5, t: 8 },
                        ]"
                        :key="row.l"
                    >
                        <div class="flex justify-between text-sm">
                            <span>{{ row.l }}</span
                            ><span class="tabular-nums">{{ row.u }} / {{ row.t }} posts</span>
                        </div>
                        <div class="mt-1 h-2 rounded-full bg-neutral-100">
                            <div class="h-full rounded-full bg-lemon-400" :style="{ width: (row.u / row.t) * 100 + '%' }" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact -->
        <section id="contact" class="bg-lemon-400 py-24">
            <div class="mx-auto grid max-w-7xl gap-12 px-5 lg:grid-cols-2">
                <div>
                    <h2 class="font-display text-5xl font-semibold leading-tight tracking-tight sm:text-6xl">
                        Let's make something worth the scroll.
                    </h2>
                    <p class="mt-5 max-w-md text-lg text-ink/75">
                        Tell us about your brand and what you need. We'll reply with ideas and a tailored proposal.
                    </p>
                </div>
                <form class="space-y-4 rounded-3xl bg-[#fffdf3] p-6 shadow-xl sm:p-8" @submit.prevent="submit">
                    <div v-if="success" class="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{{ success }}</div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <input v-model="form.name" :class="field" placeholder="Your name" required />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <input v-model="form.email" type="email" :class="field" placeholder="Email" required />
                            <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                        </div>
                        <input v-model="form.company" :class="field" placeholder="Brand / company" />
                        <input v-model="form.phone" :class="field" placeholder="Phone (optional)" />
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-medium">I'm interested in</p>
                        <div class="flex flex-wrap gap-2">
                            <label
                                v-for="s in services"
                                :key="s.key"
                                class="cursor-pointer rounded-full border px-3 py-1.5 text-sm transition"
                                :class="form.services.includes(s.key) ? 'border-ink bg-ink text-lemon-300' : 'border-ink/20 hover:border-ink'"
                            >
                                <input v-model="form.services" type="checkbox" :value="s.key" class="sr-only" />{{ s.title }}
                            </label>
                        </div>
                    </div>
                    <div>
                        <textarea v-model="form.message" rows="4" :class="field" placeholder="Tell us about your project" required />
                        <p v-if="form.errors.message" class="mt-1 text-xs text-red-600">{{ form.errors.message }}</p>
                    </div>
                    <input v-model="form.website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true" />
                    <button
                        class="group inline-flex w-full items-center justify-center gap-2 rounded-full bg-ink px-7 py-3.5 font-medium text-lemon-300 disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        Send inquiry <ArrowUpRight class="size-4 transition group-hover:-translate-y-0.5 group-hover:translate-x-0.5" />
                    </button>
                </form>
            </div>
        </section>

        <footer class="bg-ink py-10 text-sm text-[#fffdf3]/60">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-5 sm:flex-row">
                <div class="flex items-center gap-2">
                    <AppLogoIcon class="size-6" /><span class="font-display text-base text-[#fffdf3]">Lemun Peel</span>
                </div>
                <div>© {{ new Date().getFullYear() }} Lemun Peel. All rights reserved.</div>
                <Link :href="route('login')" class="hover:text-lemon-300">Team & client login</Link>
            </div>
        </footer>
    </div>
</template>

<style>
@keyframes marquee {
    from {
        transform: translateX(0);
    }
    to {
        transform: translateX(-50%);
    }
}
</style>
