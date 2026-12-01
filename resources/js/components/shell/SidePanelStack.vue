<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted } from "vue";
import { useSidePanels } from "@/composables/sidePanels";
import SidePanelFrame from "./SidePanelFrame.vue";

/**
 * The shell's side panels, over the page from the right without blocking it: Escape closes the top one, and going to
 * another page closes them all.
 */
const { panels, closeFrom, closeTop, closeAll } = useSidePanels();

// Escape belongs to the panels while one is open and nothing nearer, such as a menu, took it first.
function isEscapeForPanels(event: KeyboardEvent): boolean {
    const isOpen = panels.value.length > 0;

    return event.key === "Escape" && isOpen && !event.defaultPrevented;
}

function closeOnEscape(event: KeyboardEvent): void {
    if (!isEscapeForPanels(event)) return;

    event.preventDefault();
    closeTop();
}

let stopFollowing: () => void = () => undefined;
let shownPath = window.location.pathname;

// A partial reload, such as a loader's read, stays on the page; only another page closes the panels.
function closeOnAnotherPage(url: string): void {
    const path = new URL(url, window.location.origin).pathname;
    if (path !== shownPath) closeAll();
    shownPath = path;
}

onMounted(() => {
    document.addEventListener("keydown", closeOnEscape);
    stopFollowing = router.on("navigate", (event) => closeOnAnotherPage(event.detail.page.url));
});

onBeforeUnmount(() => {
    document.removeEventListener("keydown", closeOnEscape);
    stopFollowing();
});
</script>

<template>
    <div class="pointer-events-none absolute inset-x-0 top-10 bottom-0 z-30" data-side-panels>
        <template v-for="(panel, index) in panels" :key="panel.id">
            <SidePanelFrame
                :panel="panel"
                :index="index"
                :total="panels.length"
                :below="index > 0 ? (panels[index - 1] ?? null) : null"
                @close-from="closeFrom"
            />
        </template>
    </div>
</template>
