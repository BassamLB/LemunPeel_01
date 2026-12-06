<script setup lang="ts">
import { Download, X } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

// Shows an "Install app" chip when the browser offers PWA install (Chrome/Edge/Android).
const deferred = ref<any>(null);
const dismissed = ref(localStorage.getItem('lp-install-dismissed') === '1');

onMounted(() => {
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferred.value = e;
    });
    window.addEventListener('appinstalled', () => (deferred.value = null));
});

const install = async () => {
    deferred.value?.prompt();
    await deferred.value?.userChoice;
    deferred.value = null;
};
const dismiss = () => {
    dismissed.value = true;
    localStorage.setItem('lp-install-dismissed', '1');
};
</script>

<template>
    <div
        v-if="deferred && !dismissed"
        class="fixed bottom-4 left-1/2 z-40 flex -translate-x-1/2 items-center gap-2 rounded-full border bg-card py-1.5 pl-4 pr-1.5 shadow-lg"
    >
        <span class="text-sm">Install Lemun Peel on this device</span>
        <button class="inline-flex items-center gap-1 rounded-full bg-ink px-3 py-1 text-sm text-lemon-300" @click="install">
            <Download class="size-4" /> Install
        </button>
        <button class="p-1 text-muted-foreground" aria-label="Dismiss" @click="dismiss"><X class="size-4" /></button>
    </div>
</template>
