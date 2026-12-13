<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { useMenuTarget } from "@shared/useContextMenu";
import BesidePanel from "@components/layout/BesidePanel.vue";
import Splitter from "@components/layout/Splitter.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { useStoredNumber } from "@shared/useStoredNumber";
import type { PagePanelData } from "@/generated/types/core";

/**
 * A page with its child pages in one panel beside it: each a tab at its own address, the open one drawn below, and a
 * splitter between the two. A panel that can close has its button; a page with none open is drawn alone, and so is a
 * panel whose content takes the page's place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
    isPanelAlone?: boolean;
}>();

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");

// ----------[ Composables ]----------

const share = useStoredNumber(`page-panel-share:${props.panel.key}`, 0.6);
const panelTarget = useMenuTarget(() => ({ key: "panel", subject: props.panel.key, menu: props.panel.menu }));

// ----------[ Computed ]----------

const isOpen = computed(() => props.panel.openKey !== undefined);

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
                    <div class="flex items-center self-center" data-panel-options />
                    <template v-if="panel.menu">
                        <ItemMenuButton
                            class="self-center"
                            :mark="panelTarget.mark"
                            :subject="panel.label"
                            :menu="panel.menu"
                        />
                    </template>
                    <template v-if="panel.closeHref">
                        <IconButton
                            icon="close"
                            size="xs"
                            class="self-center"
                            :label="panel.closeLabel"
                            @click="visit(panel.closeHref)"
                        />
                    </template>
                </header>
                <div class="relative flex min-h-0 flex-1 flex-col overflow-y-auto">
                    <slot name="panel" />
                </div>
            </BesidePanel>
        </template>
    </div>
</template>
