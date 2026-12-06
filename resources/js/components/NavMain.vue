<script setup lang="ts">
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuBadge, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { Link, usePage } from '@inertiajs/vue3';
import type { Component } from 'vue';

export interface NavLink {
    title: string;
    href: string;
    icon: Component;
    badge?: number;
    exact?: boolean;
}

defineProps<{ items: NavLink[]; label?: string }>();

const page = usePage();
const isActive = (item: NavLink) => {
    const path = new URL(item.href, window.location.origin).pathname;
    const current = page.url.split('?')[0];
    return item.exact ? current === path : current === path || current.startsWith(path + '/');
};
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <SidebarGroupLabel v-if="label">{{ label }}</SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <SidebarMenuButton as-child :is-active="isActive(item)" :tooltip="item.title">
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
                <SidebarMenuBadge v-if="item.badge" class="rounded-full bg-lemon-400 text-ink">{{ item.badge }}</SidebarMenuBadge>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
