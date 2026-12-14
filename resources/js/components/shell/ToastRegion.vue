<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, ref, watch } from "vue";
import Toast from "@components/feedback/Toast.vue";
import { showToast, shownToast } from "@shared/toasts";

/**
 * The corner of the frame where a notice shows for a few seconds: the one a page action flashed, a refusal that is about
 * no field of a form, or one any part of the app shows through the shared toasts.
 */

// ----------[ State ]----------

const isWrite = ref(false);

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Watchers ]----------

watch(
    () => (page.flash as { notice?: unknown } | undefined)?.notice,
    (text) => {
        if (typeof text === "string" && text !== "") showToast(text);
    },
    { immediate: true },
);

// ----------[ Lifecycle ]----------

onBeforeUnmount(router.on("start", (event) => (isWrite.value = event.detail.visit.method !== "get")));
onBeforeUnmount(router.on("error", (event) => showRefusal(event.detail.errors)));

// ----------[ Methods ]----------

function showRefusal(errors: Record<string, unknown>): void {
    if (isWrite.value && typeof errors.form === "string") showToast(errors.form);
}
</script>

<template>
    <div aria-live="polite" class="pointer-events-none fixed right-4 bottom-4 z-50">
        <template v-if="shownToast">
            <Toast :text="shownToast" />
        </template>
    </div>
</template>
