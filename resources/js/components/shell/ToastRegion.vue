<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { watch } from "vue";
import Toast from "@components/feedback/Toast.vue";
import { showToast, shownToast } from "@shared/toasts";

/**
 * The corner of the frame where a notice shows for a few seconds: the one a page action flashed, a refusal that is about
 * no field of a form, or one any part of the app shows through the shared toasts.
 */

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

watch(
    () => page.props.errors,
    (errors) => {
        if (errors?.form) showToast(errors.form);
    },
);
</script>

<template>
    <div aria-live="polite" class="pointer-events-none fixed right-4 bottom-4 z-50">
        <template v-if="shownToast">
            <Toast :text="shownToast" />
        </template>
    </div>
</template>
