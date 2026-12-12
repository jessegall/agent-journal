<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import Tab from "@components/tabs/Tab.vue";
import TabCount from "@components/tabs/TabCount.vue";
import Tabs from "@components/tabs/Tabs.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import type { ChatLayoutData } from "@generated/types/chat";

/**
 * The chat page's frame as the design draws it: a 38 px bar with a strip of the viewer's chats, each with its agent's
 * mark, state and unread count, and the way to every chat; the conversation in the reading width, with the chat's child
 * pages in the panel beside it. The page fills both.
 */
const props = defineProps<{ layout: ChatLayoutData }>();
// Closing a tab takes the chat out of the bar; opening the chat again brings its tab back.
function closeTab(key: string): void {
    const tab = props.layout.tabs.find((candidate) => candidate.key === key);

    if (tab !== undefined) {
        router.post(tab.closeUrl, {}, { preserveScroll: true, preserveState: true, only: ["layout"] });
    }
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
                        icon="list"
                        :label="layout.listLabel"
                        size="sm"
                        :href="layout.listHref"
                        data-all-chats
                    />
                </span>
            </div>
        </div>
        <PagePanelLayout :panel="layout.panel">
            <div class="@container relative mx-auto flex min-h-0 w-full max-w-190 flex-1 flex-col">
                <slot />
            </div>
            <template #panel><slot name="panel" /></template>
        </PagePanelLayout>
    </div>
</template>
