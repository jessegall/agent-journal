<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import Tab from "@components/tabs/Tab.vue";
import TabCount from "@components/tabs/TabCount.vue";
import Tabs from "@components/tabs/Tabs.vue";
import BesidePanel from "../components/layout/BesidePanel.vue";
import Splitter from "../components/layout/Splitter.vue";
import type { ChatLayoutData } from "@generated/types/chat";

/**
 * The chat page's frame as the design draws it: a 38 px bar with a strip of the viewer's chats, each with its agent's
 * mark, state and unread count, the way to every chat and the panel buttons; the conversation in the reading width, and
 * the chosen panel beside it on a splitter, each panel a page at its own address. The page fills both.
 */
const props = defineProps<{ layout: ChatLayoutData }>();
const openPanel = computed(() => props.layout.panels.find((panel) => panel.key === props.layout.openPanelKey) ?? null);

const DEFAULT_SHARE = 0.6;
const share = ref(DEFAULT_SHARE);
const page = useTemplateRef<HTMLElement>("page");

const panelTabs = computed(() =>
    props.layout.panels.map((panel) => ({ key: panel.key, label: panel.label, icon: panel.emptyNotice.icon })),
);
const openTab = computed({
    get: () => openPanel.value?.key ?? "",
    set: (key: string) => visitPanel(props.layout.panels.find((panel) => panel.key === key)?.href ?? props.layout.closePanelHref),
});

// A panel's address keeps the conversation where it was, so moving between panels never jumps the chat.
function visitPanel(href: string): void {
    router.visit(href, { preserveScroll: true, preserveState: true });
}

// The inspector opens on its first tab and shuts again from the same button.
function toggleInspector(): void {
    const firstPanel = props.layout.panels[0];
    const target = openPanel.value === null && firstPanel !== undefined ? firstPanel.href : props.layout.closePanelHref;
    visitPanel(target);
}

// Closing a tab takes the chat out of the bar; opening the chat again brings its tab back.
function closeTab(key: string): void {
    const tab = props.layout.tabs.find((candidate) => candidate.key === key);

    if (tab !== undefined) {
        router.post(tab.closeUrl, {}, { preserveScroll: true, preserveState: true, only: ["layout"] });
    }
}

function closePanel(): void {
    visitPanel(props.layout.closePanelHref);
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-page>
        <div
            role="region"
            :aria-label="layout.tabsLabel"
            class="flex h-[38px] flex-none items-center gap-1 border-b border-border pr-3 text-body"
            data-chat-bar
        >
            <div class="flex h-full w-full min-w-0 items-stretch" data-chat-tabs>
                <Tabs
                    variant="bare"
                    :label="layout.tabsLabel"
                    :model-value="layout.currentKey"
                    :has-panels="false"
                    keeps-page-state
                    class="min-w-0 flex-1 overflow-x-auto [scrollbar-width:none]"
                    @close="closeTab"
                >
                    <template #tabs>
                        <template v-for="tab in layout.tabs" :key="tab.key">
                            <Tab
                                bare
                                strip
                                :value="tab.key"
                                :label="tab.label"
                                :href="tab.href"
                                closable
                                :data-chat-tab="tab.key"
                                class="flex min-w-0 items-center gap-1.5 whitespace-nowrap"
                            >
                                <template v-if="tab.mark !== null">
                                    <DriverMark
                                        :mark="tab.mark"
                                        :size="12"
                                        :state="tab.isWorking ? 'working' : 'idle'"
                                    />
                                </template>
                                <span class="min-w-0 truncate">{{ tab.label }}</span>
                                <template v-if="tab.count !== null">
                                    <TabCount :count="tab.count" alert :aria-label="`${tab.count}`" />
                                </template>
                            </Tab>
                        </template>
                    </template>
                </Tabs>
                <Button
                    variant="bare"
                    class="relative -ml-px flex flex-none items-center gap-1.5 border-x border-line px-2.5 before:pointer-events-none before:absolute before:inset-y-0 before:-left-1.5 before:w-1.5 before:backdrop-blur-[1.5px] before:[mask-image:linear-gradient(to_left,black,transparent)] before:content-[''] text-small whitespace-nowrap text-text-2 hover:bg-hover"
                    :href="layout.newChatHref"
                    data-new-chat
                >
                    <Icon name="plus" :size="14" />
                    <span>{{ layout.newChatLabel }}</span>
                </Button>
                <span class="flex flex-none items-center gap-0.5 pl-2">
                    <IconButton
                        icon="activity"
                        :label="layout.inspectorLabel"
                        size="sm"
                        :pressed="openPanel !== null"
                        data-chat-inspector-button
                        @click="toggleInspector"
                    />
                    <IconButton
                        icon="list"
                        :label="layout.listLabel"
                        size="sm"
                        :href="layout.listHref"
                        data-all-chats
                    />
                </span>
            </div>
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
                <BesidePanel :label="layout.inspectorLabel" data-chat-split @close="closePanel">
                    <div class="flex h-[38px] flex-none items-stretch gap-2 border-b border-border bg-bg pr-3">
                        <Tabs
                            v-model="openTab"
                            class="relative z-10 -mb-px h-[calc(100%+1px)] min-w-0 flex-1"
                            :tabs="panelTabs"
                            :label="layout.inspectorLabel"
                            variant="toolbar"
                            :has-panels="false"
                            data-chat-inspector-tabs
                        />
                        <div class="flex items-center self-center" data-chat-panel-options />
                        <IconButton
                            icon="close"
                            size="xs"
                            class="self-center"
                            :label="layout.closePanelLabel"
                            @click="closePanel"
                        />
                    </div>
                    <div class="relative min-h-0 flex-1 overflow-y-auto">
                        <slot name="panel" :panel="openPanel" />
                    </div>
                </BesidePanel>
            </template>
        </div>
    </div>
</template>
