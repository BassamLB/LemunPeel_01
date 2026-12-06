<script setup lang="ts">
import NavMain, { type NavLink } from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    BarChart3,
    Building2,
    Calendar,
    Camera,
    CheckSquare,
    ClipboardCheck,
    Globe,
    Images,
    Inbox,
    LayoutGrid,
    MessageSquarePlus,
    Sun,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<any>();
const user = computed(() => page.props.auth.user);
const counts = computed(() => page.props.counts ?? {});

const founder = computed<NavLink[]>(() => [
    { title: 'Agency overview', href: route('admin.overview'), icon: LayoutGrid, exact: true },
    { title: 'Clients', href: route('admin.clients.index'), icon: Building2 },
    { title: 'Team', href: route('admin.team.index'), icon: Users },
    { title: 'Reviews', href: route('admin.reviews.index'), icon: ClipboardCheck, badge: counts.value.reviews },
    { title: 'Client requests', href: route('admin.requests.index'), icon: Inbox, badge: counts.value.requests },
    { title: 'Leads', href: route('admin.leads.index'), icon: BarChart3, badge: counts.value.leads },
    { title: 'Activity log', href: route('admin.activity'), icon: Activity },
]);

const work = computed<NavLink[]>(() => [
    { title: 'Today', href: route('work.today'), icon: Sun, exact: true },
    { title: 'Tasks', href: route('work.tasks.index'), icon: CheckSquare },
    { title: 'Shoots', href: route('work.shoots.index'), icon: Camera },
    { title: 'Content & publishing', href: route('work.content.index'), icon: Images },
]);

const portal = computed<NavLink[]>(() => [
    { title: 'This month', href: route('portal.overview'), icon: Calendar, exact: true },
    { title: 'Approvals', href: route('portal.approvals.index'), icon: ClipboardCheck, badge: counts.value.approvals },
    { title: 'Requests', href: route('portal.requests.index'), icon: MessageSquarePlus },
]);

const footer: NavLink[] = [{ title: 'Public website', href: '/', icon: Globe }];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain v-if="user.role === 'founder'" :items="founder" label="Founder" />
            <NavMain v-if="user.role !== 'client'" :items="work" :label="user.role === 'founder' ? 'Workspace' : 'My workspace'" />
            <NavMain v-if="user.role === 'client'" :items="portal" :label="user.client_name ?? 'Client portal'" />
        </SidebarContent>

        <SidebarFooter>
            <NavMain :items="footer" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
