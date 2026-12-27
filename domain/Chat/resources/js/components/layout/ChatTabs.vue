<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, onUpdated, ref, useTemplateRef, watch } from "vue";
import { PHONE_WIDTH } from "@/composables/useSidebar";
import IconButton from "@components/button/IconButton.vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { translate } from "@shared/translate";
import type { ChatLayoutData, ChatTabData } from "@generated/types/chat";
import ChatTabLabel from "./ChatTabLabel.vue";
import HiddenTabsButton from "./HiddenTabsButton.vue";
import PhoneChatName from "./PhoneChatName.vue";

/**
 * The open chats and the button for the list of chats. The oldest tabs that do not fit go behind a number, while the
 * current and pinned tabs stay in the strip. A phone shows only the current chat's name.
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

const NUMBER_WIDTH = 52;
const BUTTON_WIDTH = 32;
const UNKNOWN_TAB_WIDTH = 150;
const TAB_GAP = 2;

// ----------[ State ]----------

const band = useTemplateRef<HTMLElement>("band");
const hiddenKeys = ref<string[]>([]);
const bandWidth = ref(0);
const isPhone = ref(window.matchMedia(PHONE_WIDTH).matches);
const widths = new Map<string, number>();
const observer = new ResizeObserver(measureBand);

// ----------[ Computed ]----------

const shownTabs = computed(() => props.layout.tabs.filter((tab) => !hiddenKeys.value.includes(tab.key)));
const hiddenTabs = computed(() => props.layout.tabs.filter((tab) => hiddenKeys.value.includes(tab.key)));
const openTab = computed(() => props.layout.tabs.find((tab) => tab.key === props.layout.currentKey));
const otherTabs = computed(() => props.layout.tabs.filter((tab) => tab.key !== props.layout.currentKey));
const isAlone = computed(() => props.layout.tabs.length === 1);

// ----------[ Watchers ]----------

watch(() => props.layout.tabs.map((tab) => `${tab.key}:${tab.openedRank}:${tab.isPinned}`).join(), fit);
watch(() => props.layout.currentKey, fit);
watch(bandWidth, fit);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (band.value) {
        observer.observe(band.value);
        remember();
        measureBand();
    }
});

onUpdated(remember);
onBeforeUnmount(() => observer.disconnect());

// ----------[ Methods ]----------

function measureBand(): void {
    isPhone.value = window.matchMedia(PHONE_WIDTH).matches;
    const buttons = props.layout.contextMenu ? 2 : 1;
    bandWidth.value = Math.max(0, (band.value?.clientWidth ?? 0) - buttons * BUTTON_WIDTH);
}

function remember(): void {
    if (!band.value) return;

    for (const element of band.value.querySelectorAll<HTMLElement>("[data-tab-key]")) {
        widths.set(element.dataset.tabKey ?? "", element.offsetWidth);
    }
}

function widthOf(key: string): number {
    return (widths.get(key) ?? UNKNOWN_TAB_WIDTH) + TAB_GAP;
}

function isKept(tab: ChatTabData): boolean {
    return tab.key === props.layout.currentKey || tab.isPinned;
}

function fit(): void {
    const tabs = props.layout.tabs;
    const total = (keys: string[]) => keys.reduce((sum, key) => sum + widthOf(key), 0);
    const shown = tabs.map((tab) => tab.key);
    const hidden: string[] = [];
    const oldestFirst = tabs.filter((tab) => !isKept(tab)).sort((one, other) => other.openedRank - one.openedRank);

    if (bandWidth.value > 0 && total(shown) > bandWidth.value) {
        for (const tab of oldestFirst) {
            if (total(shown) + NUMBER_WIDTH <= bandWidth.value) {
                break;
            }

            shown.splice(shown.indexOf(tab.key), 1);
            hidden.push(tab.key);
        }
    }

    hiddenKeys.value = hidden;
    void nextTick(remember);
}

function openSwitcher(event: MouseEvent): void {
    emit("openSwitcher", event.currentTarget as HTMLElement);
}
</script>

<template>
    <div ref="band" class="flex min-w-0 flex-1 items-center gap-1" data-chat-tabs-band>
        <template v-if="isPhone && openTab">
            <PhoneChatName :tab="openTab" :hidden-tabs="otherTabs" @open="emit('openSwitcher', $event)" />
        </template>
        <template v-else>
            <Tabs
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
