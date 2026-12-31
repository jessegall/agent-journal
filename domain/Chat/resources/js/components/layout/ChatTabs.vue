<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { translate } from "@shared/translate";
import { useFullScreen } from "@shared/fullScreen";
import { useFittingTabs } from "@shared/useFittingTabs";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import type { ChatLayoutData, ChatTabData } from "@generated/types/chat";
import ChatTabLabel from "./ChatTabLabel.vue";
import HiddenTabsButton from "./HiddenTabsButton.vue";
import PhoneChatName from "./PhoneChatName.vue";

/**
 * The open chats and the button for the list of chats. The oldest tabs that do not fit go behind a number, while the
 * current and pinned tabs stay in the strip. A phone shows only the current chat's name, and so
 * does full screen.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: ChatLayoutData;
}>();

const emit = defineEmits<{
    closeTab: [key: string];
    moveTab: [key: string, before: string | null];
    openSwitcher: [anchor: HTMLElement];
}>();

const BUTTON_WIDTH = 32;

// ----------[ State ]----------

const band = useTemplateRef<HTMLElement>("band");

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);
const { isFullScreen } = useFullScreen();

const hiddenKeys = useFittingTabs(
    band,
    () => props.layout.tabs.map((tab) => ({ key: tab.key, isKept: isKept(tab), rank: tab.openedRank })),
    () => (props.layout.contextMenu ? 2 : 1) * BUTTON_WIDTH,
);

// ----------[ Computed ]----------

const shownTabs = computed(() => props.layout.tabs.filter((tab) => !hiddenKeys.value.includes(tab.key)));
const hiddenTabs = computed(() => props.layout.tabs.filter((tab) => hiddenKeys.value.includes(tab.key)));
const openTab = computed(() => props.layout.tabs.find((tab) => tab.key === props.layout.currentKey));
const otherTabs = computed(() => props.layout.tabs.filter((tab) => tab.key !== props.layout.currentKey));
const isAlone = computed(() => props.layout.tabs.length === 1);

// ----------[ Methods ]----------

function isKept(tab: ChatTabData): boolean {
    return tab.key === props.layout.currentKey || tab.isPinned;
}

function openSwitcher(event: MouseEvent): void {
    emit("openSwitcher", event.currentTarget as HTMLElement);
}
</script>

<template>
    <div
        ref="band"
        class="flex min-w-0 flex-1 items-center gap-1"
        :class="{ 'justify-end': isFullScreen }"
        data-chat-tabs-band
    >
        <template v-if="isFullScreen && openTab">
            <span class="mr-auto flex min-w-0 items-center gap-1.5 px-1.5 font-semibold" data-chat-full-screen-name>
                <ChatTabLabel :tab="openTab" />
            </span>
        </template>
        <template v-if="isPhone && openTab">
            <PhoneChatName
                v-show="!isFullScreen"
                :tab="openTab"
                :hidden-tabs="otherTabs"
                @open="emit('openSwitcher', $event)"
            />
        </template>
        <template v-else>
            <Tabs
                v-show="!isFullScreen"
                variant="bare"
                :label="layout.tabsLabel"
                :model-value="layout.currentKey"
                :has-panels="false"
                keeps-page-state
                reorderable
                class="min-w-0"
                @close="emit('closeTab', $event)"
                @move="(key, before) => emit('moveTab', key, before)"
            >
                <template #tabs>
                    <template v-for="tab in shownTabs" :key="tab.key">
                        <Tab
                            bare
                            pill
                            :closable="!tab.isPinned"
                            :data-context-menu="tab.contextMenu?.mark"
                            :alone="isAlone"
                            :pinned="tab.isPinned"
                            :fixed="tab.moveUrl === null"
                            :value="tab.key"
                            :label="tab.label"
                            :href="tab.key === layout.currentKey ? undefined : tab.href"
                            :data-chat-tab="tab.key"
                        >
                            <ChatTabLabel :tab="tab" />
                        </Tab>
                    </template>
                </template>
                <template v-if="hiddenTabs.length > 0" #end>
                    <HiddenTabsButton :tabs="hiddenTabs" @open="emit('openSwitcher', $event)" />
                </template>
            </Tabs>
            <IconButton
                v-show="!isFullScreen"
                icon="plus"
                size="lg"
                round
                bold
                :icon-size="14"
                :label="translate('chat.frontend.composables.use_chat_switcher_shortcut.find_a_chat')"
                haspopup="dialog"
                :tooltip="false"
                data-chat-switcher-trigger
                @click="openSwitcher"
            />
        </template>
        <slot />
    </div>
</template>
