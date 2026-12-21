<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, useTemplateRef, watch, watchEffect } from "vue";
import { notePanelOpen, wasPanelClosed, wasPanelOpen } from "@shared/panelOpenState";
import BesidePanel from "@components/layout/BesidePanel.vue";
import Splitter from "@components/layout/Splitter.vue";
import PanelContent from "@components/panel/PanelContent.vue";
import { useStoredNumber } from "@shared/useStoredNumber";
import type { PagePanelData } from "@/generated/types/core";

/**
 * A page with its child pages in one panel beside it, each at its own address, and a splitter between the two. A page
 * with none open is drawn alone, and so is a panel in the page's place. The page has its new width at once and the panel
 * slides in and out as a whole, so no text moves to another line on the way.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        panel: PagePanelData;
        isPanelAlone?: boolean;
        width?: number;
    }>(),
    {
        width: 460,
    },
);

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");
const isEntering = props.panel.openKey !== undefined && wasPanelClosed(props.panel.key);
const isLeaving = ref(props.panel.openKey === undefined && wasPanelOpen(props.panel.key));

let widthOpen = 0;

// ----------[ Composables ]----------

const share = useStoredNumber(`page-panel-share:${props.panel.key}`, null);

// ----------[ Computed ]----------

const isOpen = computed(() => props.panel.openKey !== undefined);
const pageWidth = computed(() => (isBesidePanel() ? widthBesidePanel() : "100%"));

const dragged = computed({
    get: () => share.value ?? shareOfFirstWidth(),
    set: (changed: number) => (share.value = changed),
});

// ----------[ Watchers ]----------

watchEffect(() => notePanelOpen(props.panel.key, isOpen.value));

// Measured before the page takes the room of a panel that closes, which leaves the panel none.
watch(isOpen, noteWidth, { flush: "pre" });

// ----------[ Lifecycle ]----------

onMounted(() => window.requestAnimationFrame(finishLeaving));

// ----------[ Methods ]----------

function finishLeaving(): void {
    isLeaving.value = false;
}

function isBesidePanel(): boolean {
    return isOpen.value && !props.isPanelAlone;
}

function widthBesidePanel(): string {
    return share.value === null ? `calc(100% - ${props.width}px)` : `${share.value * 100}%`;
}

function shareOfFirstWidth(): number {
    return 1 - props.width / (frame.value?.clientWidth ?? 2 * props.width);
}

function noteWidth(): void {
    widthOpen = frame.value?.querySelector<HTMLElement>("[data-page-panel]")?.offsetWidth ?? 0;
}

function keepWidth(element: Element): void {
    (element as HTMLElement).style.width = `${widthOpen}px`;
}

function visit(href: string | undefined): void {
    if (href !== undefined) router.visit(href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div ref="frame" class="@container/beside relative flex h-full min-h-0 flex-1 overflow-hidden">
        <div
            class="min-h-0 min-w-0 flex-col @max-3xl/beside:basis-full!"
            :class="isPanelAlone ? 'hidden' : 'flex'"
            :style="{ flex: `0 0 ${pageWidth}` }"
            data-page-panel-page
        >
            <slot />
        </div>
        <template v-if="isOpen && !isPanelAlone">
            <Splitter
                v-model="dragged"
                axis="x"
                class="@max-3xl/beside:hidden"
                :span="frame?.clientWidth ?? 1000"
                :aria-label="panel.widthLabel"
            />
        </template>
        <Transition
            :appear="isEntering"
            enter-active-class="transition-[translate] duration-200 ease-out motion-reduce:transition-none"
            enter-from-class="translate-x-full"
            leave-active-class="absolute inset-y-0 right-0 transition-[translate] duration-200 ease-out motion-reduce:transition-none"
            leave-to-class="translate-x-full"
            @before-leave="keepWidth"
        >
            <BesidePanel v-if="isOpen" :label="panel.label" data-page-panel @close="visit(panel.closeHref)">
                <PanelContent :panel="panel" @close="visit(panel.closeHref)"><slot name="panel" /></PanelContent>
            </BesidePanel>
        </Transition>
        <Transition
            leave-active-class="transition-[translate] duration-200 ease-out motion-reduce:transition-none"
            leave-to-class="translate-x-full"
        >
            <div
                v-if="isLeaving"
                class="absolute inset-y-0 right-0 border-l border-border bg-bg @max-xl/beside:w-full!"
                :style="{ width: `calc(100% - ${widthBesidePanel()})` }"
                aria-hidden="true"
                data-page-panel-leaving
            />
        </Transition>
    </div>
</template>
