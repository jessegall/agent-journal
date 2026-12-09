<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, shallowRef, watch } from "vue";
import { OVERLAY_LAYER_ID } from "@/composables/overlayLayer";
import { isProtectedViewOpen } from "@/composables/protectedView";
import { useSidePanels, type SidePanel } from "@/composables/sidePanels";
import SidePanelFrame from "./SidePanelFrame.vue";

/**
 * The shell's opened panels as full-height sheets from the right in the overlay layer, each over its own backdrop, a
 * later one over an earlier one: a backdrop's click or Escape closes the top one, and another page closes them all.
 */
const { panels, closeFrom, closeTop, closeAll } = useSidePanels();

type ShownSidePanel = {
    panel: SidePanel;
    index: number;
    total: number;
    below: SidePanel | null;
    isOpen: boolean;
};

const leaving = shallowRef<ShownSidePanel[]>([]);
const shown = computed(() => [...presentPanels(panels.value), ...leaving.value]);

watch(panels, (open, previous) => {
    const openIds = new Set(open.map((panel) => panel.id));
    const closed = presentPanels(previous)
        .filter(({ panel }) => !openIds.has(panel.id))
        .map((panel) => ({ ...panel, isOpen: false }));

    leaving.value = [...leaving.value, ...closed];
});

function presentPanels(open: readonly SidePanel[]): ShownSidePanel[] {
    return open.map((panel, index) => ({
        panel,
        index,
        total: open.length,
        below: open[index - 1] ?? null,
        isOpen: true,
    }));
}

function removeClosedPanel(id: string): void {
    leaving.value = leaving.value.filter(({ panel }) => panel.id !== id);
}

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
        <div v-show="isProtectedViewOpen" class="pointer-events-none fixed inset-0 z-(--z-scrim)" data-side-panels>
            <template v-for="sheet in shown" :key="sheet.panel.id">
                <div class="absolute inset-0 isolate" :class="{ 'pointer-events-auto': sheet.isOpen }" data-side-panel-layer>
                    <SidePanelFrame
                        v-bind="sheet"
                        @close-from="closeFrom"
                        @closed="removeClosedPanel"
                    />
                </div>
            </template>
        </div>
    </Teleport>
</template>
