<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, useTemplateRef } from "vue";
import FloatingIconButton from "@components/button/FloatingIconButton.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import ViewMenu from "@components/menu/ViewMenu.vue";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { useMenuTarget } from "@shared/useContextMenu";
import BesidePanel from "@components/layout/BesidePanel.vue";
import Splitter from "@components/layout/Splitter.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { useStoredNumber } from "@shared/useStoredNumber";
import type { PagePanelData } from "@/generated/types/core";

/**
 * A page with its child pages in one panel beside it: each a tab at its own address, the open one drawn below, and a
 * splitter between the two. The panel's one menu holds the open tab's view options and Close; a page with none open is
 * drawn alone, and so is a panel whose content takes the page's place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
    isPanelAlone?: boolean;
}>();

const VIEW_OPTIONS = providePanelViewOptions();

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");

// ----------[ Composables ]----------

const share = useStoredNumber(`page-panel-share:${props.panel.key}`, 0.5);
const panelTarget = useMenuTarget(() => ({ key: "panel", subject: props.panel.key, menu: props.panel.menu }));

// ----------[ Computed ]----------

const isOpen = computed(() => props.panel.openKey !== undefined);
const opener = computed(() => (isOpen.value ? undefined : props.panel.tabs[0]));
const hasMenu = computed(() => VIEW_OPTIONS.value.length > 0 || props.panel.closeHref !== undefined);

// ----------[ Methods ]----------

function visit(href: string | undefined): void {
    if (href !== undefined) router.visit(href, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <div ref="frame" class="relative flex h-full min-h-0 flex-1">
        <div
            class="min-h-0 min-w-0 flex-col"
            :class="[isPanelAlone ? 'hidden' : 'flex', { 'flex-1': !isOpen }]"
            :style="isOpen ? { flex: `0 0 ${share * 100}%` } : undefined"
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
        <template v-if="isOpen">
            <template v-if="!isPanelAlone">
                <Splitter v-model="share" axis="x" :span="frame?.clientWidth ?? 1000" :aria-label="panel.widthLabel" />
            </template>
            <BesidePanel :label="panel.label" data-page-panel @close="visit(panel.closeHref)">
                <header
                    class="flex h-[38px] flex-none items-stretch gap-2 border-b border-border bg-bg pr-3"
                    :data-context-menu="panel.menu ? panelTarget.mark : undefined"
                >
                    <Tabs
                        :model-value="panel.openKey ?? ''"
                        class="relative z-10 -mb-px h-[calc(100%+1px)] min-w-0 flex-1"
                        :tabs="panel.tabs"
                        :label="panel.label"
                        variant="toolbar"
                        :has-panels="false"
                        keeps-page-state
                        data-page-panel-tabs
                    />
                    <template v-if="hasMenu">
                        <ViewMenu
                            class="self-center"
                            icon="dots-vertical"
                            :label="panel.label"
                            :options="VIEW_OPTIONS"
                            data-panel-menu
                            @choose="(index, choice) => VIEW_OPTIONS[index]?.choose(choice)"
                        >
                            <template v-if="panel.closeHref">
                                <MenuItem data-panel-close @click="visit(panel.closeHref)">
                                    {{ panel.closeLabel }}
                                </MenuItem>
                            </template>
                        </ViewMenu>
                    </template>
                </header>
                <div class="relative flex min-h-0 flex-1 flex-col overflow-y-auto">
                    <slot name="panel" />
                </div>
            </BesidePanel>
        </template>
    </div>
</template>
