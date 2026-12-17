<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, ref, useTemplateRef, watchEffect } from "vue";
import FloatingIconButton from "@components/button/FloatingIconButton.vue";
import IconButton from "@components/button/IconButton.vue";
import ViewMenu from "@components/menu/ViewMenu.vue";
import { notePanelOpen, wasPanelClosed } from "@shared/panelOpenState";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { useMenuTarget } from "@shared/useContextMenu";
import BesidePanel from "@components/layout/BesidePanel.vue";
import Splitter from "@components/layout/Splitter.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { useStoredNumber } from "@shared/useStoredNumber";
import type { PagePanelData } from "@/generated/types/core";

/**
 * A page with its child pages in one panel beside it: each a tab at its own address, or the open one's name where the
 * panel has no tabs, the open one drawn below, and a splitter between the two. The panel's head holds the open page's
 * view options and Close; a page with none open is drawn alone, and so is a panel whose content takes the page's place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
    isPanelAlone?: boolean;
}>();

const VIEW_OPTIONS = providePanelViewOptions();
const SLIDE =
    "transition-[flex-basis] duration-200 ease-out in-[.resizing]:transition-none motion-reduce:transition-none";

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");
const isEntering = ref(props.panel.openKey !== undefined && wasPanelClosed(props.panel.key));
const isShown = ref(false);

// ----------[ Composables ]----------

const share = useStoredNumber(`page-panel-share:${props.panel.key}`, 0.5);
const panelTarget = useMenuTarget(() => ({ key: "panel", subject: props.panel.key, menu: props.panel.menu }));

// ----------[ Computed ]----------

const isOpen = computed(() => props.panel.openKey !== undefined);
const opener = computed(() => (isOpen.value ? undefined : props.panel.tabs[0]));
const pageShare = computed(() => (isOpen.value && !props.isPanelAlone && !isEntering.value ? share.value : 1));

// ----------[ Watchers ]----------

watchEffect(() => notePanelOpen(props.panel.key, isOpen.value));

// ----------[ Lifecycle ]----------

onMounted(enter);

// ----------[ Methods ]----------

function enter(): void {
    window.requestAnimationFrame(show);
}

function show(): void {
    isShown.value = true;
    window.requestAnimationFrame(finishEntering);
}

function finishEntering(): void {
    isEntering.value = false;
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
    <div ref="frame" class="relative flex h-full min-h-0 flex-1">
        <div
            class="min-h-0 min-w-0 flex-col"
            :class="[isPanelAlone ? 'hidden' : 'flex', { [SLIDE]: isShown }]"
            :style="{ flex: `0 0 ${pageShare * 100}%` }"
            data-page-panel-page
        >
            <slot />
        </div>
        <template v-if="opener">
            <div class="absolute top-3 right-3 z-10">
                <FloatingIconButton
                    icon="sidebar-expand"
                    :label="panel.openLabel"
                    :href="opener.href"
                    data-panel-opener
                />
            </div>
        </template>
        <template v-if="isOpen && !isPanelAlone">
            <Splitter v-model="share" axis="x" :span="frame?.clientWidth ?? 1000" :aria-label="panel.widthLabel" />
        </template>
        <Transition
            :appear="isEntering"
            enter-active-class="transition-[opacity,translate] duration-200 ease-out motion-reduce:transition-none"
            enter-from-class="translate-x-6 opacity-0"
            leave-active-class="absolute inset-y-0 right-0 transition-[opacity,translate] duration-200 ease-out motion-reduce:transition-none"
            leave-to-class="translate-x-full opacity-0"
            @before-leave="keepWidth"
        >
            <BesidePanel v-if="isOpen" :label="panel.label" data-page-panel @close="visit(panel.closeHref)">
                <header
                    class="flex h-[38px] flex-none items-center gap-1 border-b border-border bg-bg pr-2"
                    :data-context-menu="panel.menu ? panelTarget.mark : undefined"
                >
                    <template v-if="panel.tabs.length > 0">
                        <Tabs
                            :model-value="panel.openKey ?? ''"
                            class="relative z-10 -mb-px mr-1 h-[calc(100%+1px)] min-w-0 flex-1 self-start"
                            :tabs="panel.tabs"
                            :label="panel.label"
                            variant="toolbar"
                            :has-panels="false"
                            keeps-page-state
                            data-page-panel-tabs
                        />
                    </template>
                    <template v-else>
                        <h2 class="min-w-0 flex-1 truncate pl-3 text-body font-medium" data-page-panel-heading>
                            {{ panel.heading }}
                        </h2>
                    </template>
                    <template v-if="VIEW_OPTIONS.length > 0">
                        <ViewMenu
                            icon="dots-vertical"
                            :label="panel.label"
                            :options="VIEW_OPTIONS"
                            data-panel-menu
                            @choose="(index, choice) => VIEW_OPTIONS[index]?.choose(choice)"
                        />
                    </template>
                    <template v-if="panel.closeHref">
                        <IconButton
                            icon="close"
                            size="sm"
                            :label="panel.closeLabel"
                            tooltip
                            data-panel-close
                            @click="visit(panel.closeHref)"
                        />
                    </template>
                </header>
                <div class="relative flex min-h-0 flex-1 flex-col overflow-y-auto">
                    <slot name="panel" />
                </div>
            </BesidePanel>
        </Transition>
    </div>
</template>
