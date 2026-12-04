<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted } from "vue";
import { OVERLAY_LAYER_ID } from "@/composables/overlayLayer";
import { useSidePanels } from "@/composables/sidePanels";
import Scrim from "@components/dialog/Scrim.vue";
import SidePanelFrame from "./SidePanelFrame.vue";

/**
 * The shell's opened panels as full-height sheets from the right in the overlay layer, each over its own backdrop, a
 * later one over an earlier one: a backdrop's click or Escape closes the top one, and another page closes them all.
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
// The path of the page the panels belong to, known once the stack is in the browser.
let shownPath = "";

// A partial reload, such as a loader's read, stays on the page; only another page closes the panels.
function closeOnAnotherPage(url: string): void {
    const path = new URL(url, window.location.origin).pathname;
    if (path !== shownPath) closeAll();
    shownPath = path;
}

onMounted(() => {
    shownPath = window.location.pathname;
    document.addEventListener("keydown", closeOnEscape);
    stopFollowing = router.on("navigate", (event) => closeOnAnotherPage(event.detail.page.url));
});

onBeforeUnmount(() => {
    document.removeEventListener("keydown", closeOnEscape);
    stopFollowing();
});
</script>

<template>
    <Teleport :to="`#${OVERLAY_LAYER_ID}`" defer>
        <div class="pointer-events-none fixed inset-0 z-(--z-scrim)" data-side-panels>
            <template v-for="(panel, index) in panels" :key="panel.id">
                <div class="pointer-events-auto absolute inset-0 isolate" data-side-panel-layer>
                    <Scrim @close="closeFrom(index)" />
                    <SidePanelFrame
                        :panel="panel"
                        :index="index"
                        :total="panels.length"
                        :below="index > 0 ? (panels[index - 1] ?? null) : null"
                        @close-from="closeFrom"
                    />
                </div>
            </template>
        </div>
    </Teleport>
</template>
