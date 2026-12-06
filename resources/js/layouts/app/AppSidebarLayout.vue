<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import FlashToast from '@/components/lp/FlashToast.vue';
import InstallPrompt from '@/components/lp/InstallPrompt.vue';
import type { BreadcrumbItemType } from '@/types';

withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItemType[] }>(), { breadcrumbs: () => [] });
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <div class="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6">
                <slot />
            </div>
        </AppContent>
        <FlashToast />
        <InstallPrompt />
    </AppShell>
</template>
