<script setup lang="ts">
import ViewMenu from "@components/menu/ViewMenu.vue";
import ScrollPane from "@components/layout/ScrollPane.vue";
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, useTemplateRef, watchEffect } from "vue";
import { notePanelOpen, wasPanelClosed, wasPanelOpen } from "@shared/panelOpenState";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { useMenuTarget } from "@shared/useContextMenu";
import BesidePanel from "@components/layout/BesidePanel.vue";
import Splitter from "@components/layout/Splitter.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import PanelRecord from "@components/panel/PanelRecord.vue";
import PanelTabs from "@components/tabs/PanelTabs.vue";
import { useStoredNumber } from "@shared/useStoredNumber";
import type { ChildScreenTabData, PagePanelData } from "@/generated/types/core";

/**
 * A page with its child pages in one panel beside it: each a tab at its own address, or the open one's name where it
 * is no tab, the open one drawn below, and a splitter between the two. The open page's view options stand behind
 * the dots after them and Close at the end; the header of an open record takes the place of the tabs. A page with none
 * open is drawn alone, and so is a panel in the page's place. The page has its new width at once and the panel slides in
 * and out as a whole, so no text moves to another line on the way.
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

const VIEW_OPTIONS = providePanelViewOptions();

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");
const isEntering = props.panel.openKey !== undefined && wasPanelClosed(props.panel.key);
const isLeaving = ref(props.panel.openKey === undefined && wasPanelOpen(props.panel.key));

// ----------[ Composables ]----------

const share = useStoredNumber(`page-panel-share:${props.panel.key}`, null);
const panelTarget = useMenuTarget(() => ({ key: "panel", subject: props.panel.key, menu: props.panel.menu }));

// ----------[ Computed ]----------

const isOpen = computed(() => props.panel.openKey !== undefined);
const hasOpenTab = computed(() => props.panel.tabs.length > 1 && props.panel.tabs.some(isOpenTab));
const pageWidth = computed(() => (isBesidePanel() ? widthBesidePanel() : "100%"));

const dragged = computed({
    get: () => share.value ?? shareOfFirstWidth(),
    set: (changed: number) => (share.value = changed),
});

// ----------[ Watchers ]----------

watchEffect(() => notePanelOpen(props.panel.key, isOpen.value));

// ----------[ Lifecycle ]----------

onMounted(() => window.requestAnimationFrame(finishLeaving));

// ----------[ Methods ]----------

function finishLeaving(): void {
    isLeaving.value = false;
}

function isOpenTab(tab: ChildScreenTabData): boolean {
    return tab.key === props.panel.openKey;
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

function keepWidth(element: Element): void {
    const panel = element as HTMLElement;

    panel.style.width = `${panel.offsetWidth}px`;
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
                <template v-if="panel.backHref">
                    <PanelRecord :panel="panel">
                        <ScrollPane fills><slot name="panel" /></ScrollPane>
                    </PanelRecord>
                </template>
                <template v-else>
                    <PanelHeader
                        :title="panel.heading ?? panel.label"
                        :close-label="panel.closeLabel"
                        :data-context-menu="panel.menu ? panelTarget.mark : undefined"
                        @close="visit(panel.closeHref)"
                    >
                        <template v-if="hasOpenTab" #tabs>
                            <PanelTabs :tabs="panel.tabs" :open-key="panel.openKey" :label="panel.label" />
                        </template>
                        <template v-if="VIEW_OPTIONS.length > 0" #menu>
                            <ViewMenu :label="panel.label" :options="VIEW_OPTIONS" data-panel-menu />
                        </template>
                    </PanelHeader>
                    <ScrollPane class="relative"><slot name="panel" /></ScrollPane>
                </template>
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
