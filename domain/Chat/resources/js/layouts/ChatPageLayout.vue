<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import TextLink from "@components/Text/TextLink.vue";
import Tabs from "@components/tabs/Tabs.vue";
import BesidePanel from "../components/layout/BesidePanel.vue";
import Splitter from "../components/layout/Splitter.vue";
import type { ChatLayoutData, ChatPanelData } from "@generated/types/chat";

/**
 * The chat page's frame: the tabs of the viewer's chats above, the conversation in the reading width, and the chosen
 * panel beside it on a splitter. The page fills the conversation and the panel.
 */
const props = defineProps<{ layout: ChatLayoutData }>();
const openPanel = defineModel<ChatPanelData | null>("panel", { default: null });

const DEFAULT_SHARE = 0.6;
const share = ref(DEFAULT_SHARE);
const page = useTemplateRef<HTMLElement>("page");

function togglePanel(panel: ChatPanelData): void {
    openPanel.value = openPanel.value?.prop === panel.prop ? null : panel;
}

function closePanel(): void {
    openPanel.value = null;
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page>
        <div class="flex h-10 flex-none items-stretch gap-1 border-b border-border px-2" data-chat-bar>
            <Tabs
                variant="toolbar"
                :label="layout.tabsLabel"
                :tabs="layout.tabs"
                :model-value="layout.currentKey"
                keeps-page-state
                :has-panels="false"
                class="min-w-0 overflow-x-auto [scrollbar-width:none]"
            />
            <span class="flex flex-none items-center px-2 text-small">
                <TextLink variant="quiet" :href="layout.listHref">{{ layout.listLabel }}</TextLink>
            </span>
            <span class="flex-1"></span>
            <span class="flex flex-none items-center gap-0.5">
                <template v-for="panel in layout.panels" :key="panel.prop">
                    <IconButton
                        :icon="panel.icon"
                        :label="panel.label"
                        size="sm"
                        :pressed="openPanel?.prop === panel.prop"
                        :data-chat-panel-button="panel.prop"
                        @click="togglePanel(panel)"
                    />
                </template>
            </span>
        </div>
        <div ref="page" class="flex min-h-0 flex-1">
            <div
                class="@container relative mx-auto flex min-h-0 w-full max-w-190 flex-col"
                :style="openPanel ? { flexBasis: `${share * 100}%`, flexGrow: 0, flexShrink: 0 } : undefined"
                :class="openPanel ? '' : 'flex-1'"
            >
                <slot />
            </div>
            <template v-if="openPanel">
                <Splitter v-model="share" axis="x" :span="page?.clientWidth ?? 1000" :aria-label="layout.widthLabel" />
                <BesidePanel :label="openPanel.label" data-chat-split @close="closePanel">
                    <div class="flex h-10 flex-none items-center gap-2 border-b border-border px-3">
                        <span class="flex-1 text-small font-medium text-text">{{ openPanel.label }}</span>
                        <IconButton icon="close" size="xs" :label="layout.closePanelLabel" @click="closePanel" />
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto">
                        <slot name="panel" :panel="openPanel" />
                    </div>
                </BesidePanel>
            </template>
        </div>
    </div>
</template>
