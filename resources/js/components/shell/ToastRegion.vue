<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import Toast from "@components/feedback/Toast.vue";
import { useRouterMiddleware } from "@/framework/routerMiddleware";
import { showInTopLayer } from "@/composables/overlayLayer";
import { dismissToast, showNotice, showToast, shownToasts } from "@shared/toasts";

/**
 * The corner of the frame where notices stack for a few seconds, above everything else: the one a page action flashed,
 * a refusal that is about no field of a form, and those any part of the app shows through the shared toasts.
 */

// ----------[ State ]----------

const isWrite = ref(false);
const region = useTemplateRef<HTMLElement>("region");

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Watchers ]----------

watch(
    [() => flashed("notice"), () => flashed("noticeId")],
    ([text, id]) => typeof text === "string" && text !== "" && showNotice(text, id),
    { immediate: true },
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (region.value) {
        showInTopLayer(region.value);
    }
});

onBeforeUnmount(
    useRouterMiddleware([
        {
            handlers: () => ({
                start: ({ visit }) => {
                    isWrite.value = visit.method !== "get";
                },
                error: ({ errors }) => showRefusal(errors),
            }),
        },
    ]),
);

// ----------[ Methods ]----------

function flashed(name: string): unknown {
    return (page.flash as Record<string, unknown> | undefined)?.[name];
}

function showRefusal(errors: Record<string, unknown>): void {
    if (isWrite.value && typeof errors.form === "string") showToast(errors.form, "danger");
}
</script>

<template>
    <div
        ref="region"
        popover="manual"
        aria-live="polite"
        class="pointer-events-none fixed inset-auto right-4 bottom-4 m-0 flex flex-col items-end gap-2 overflow-visible border-0 bg-transparent p-0"
        data-toast-region
    >
        <TransitionGroup
            enter-active-class="transition duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="absolute transition duration-(--duration-pop) ease-journal motion-reduce:transition-none"
            leave-to-class="translate-x-4 opacity-0"
            move-class="transition-transform duration-(--duration-pop) ease-journal"
        >
            <template v-for="toast in shownToasts" :key="toast.id">
                <Toast :text="toast.text" :tone="toast.tone" @close="dismissToast(toast.id)" />
            </template>
        </TransitionGroup>
    </div>
</template>
