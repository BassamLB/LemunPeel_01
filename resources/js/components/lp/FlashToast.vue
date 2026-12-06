<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage<any>();
const message = ref<string | null>(null);
let timer: ReturnType<typeof setTimeout>;

watch(
    () => page.props.flash?.success,
    (v) => {
        if (!v) return;
        message.value = v;
        clearTimeout(timer);
        timer = setTimeout(() => (message.value = null), 9000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-from-class="translate-y-4 opacity-0"
        leave-to-class="translate-y-4 opacity-0"
        enter-active-class="transition"
        leave-active-class="transition"
    >
        <div v-if="message" class="fixed bottom-4 right-4 z-50 flex max-w-md items-start gap-3 rounded-xl border bg-card p-4 shadow-lg">
            <CheckCircle2 class="mt-0.5 size-5 shrink-0 text-emerald-600" />
            <p class="text-sm">{{ message }}</p>
            <button class="text-muted-foreground hover:text-foreground" @click="message = null"><X class="size-4" /></button>
        </div>
    </Transition>
</template>
