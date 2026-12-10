<script setup lang="ts">
/**
 * The corner of the frame where the notice a page action flashed shows for a few seconds.
 */
import { usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import Toast from "@components/feedback/Toast.vue";

const SHOWN_FOR_MS = 4000;

const page = usePage();
const notice = ref<string | null>(null);
let hideTimer: ReturnType<typeof setTimeout> | undefined;

function show(text: string): void {
    notice.value = text;
    clearTimeout(hideTimer);
    hideTimer = setTimeout(() => {
        notice.value = null;
    }, SHOWN_FOR_MS);
}

watch(
    () => (page.flash as { notice?: unknown } | undefined)?.notice,
    (text) => {
        if (typeof text === "string" && text !== "") show(text);
    },
    { immediate: true },
);

onBeforeUnmount(() => clearTimeout(hideTimer));
</script>

<template>
    <div aria-live="polite" class="pointer-events-none fixed right-4 bottom-4 z-50">
        <template v-if="notice !== null">
            <Toast :text="notice" />
        </template>
    </div>
</template>
