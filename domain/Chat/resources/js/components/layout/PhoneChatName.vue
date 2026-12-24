<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import type { ChatTabData } from "@generated/types/chat";
import ChatTabLabel from "./ChatTabLabel.vue";
import HiddenTabsCount from "./HiddenTabsCount.vue";

/**
 * The chat you look at on a phone, where one name fits: with how many other chats are open. It opens the list of chats.
 */

// ----------[ Setup ]----------

defineProps<{
    tab: ChatTabData;
    hiddenTabs: ChatTabData[];
}>();

const emit = defineEmits<{
    open: [anchor: HTMLElement];
}>();

// ----------[ Methods ]----------

function open(event: MouseEvent): void {
    emit("open", event.currentTarget as HTMLElement);
}
</script>

<template>
    <BaseButton
        class="inline-flex h-11 min-w-0 items-center gap-1.5 rounded-lg px-1.5 text-card font-semibold text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        aria-haspopup="listbox"
        :data-chat-tab="tab.key"
        :data-context-menu="tab.contextMenu?.mark"
        @click="open"
    >
        <ChatTabLabel :tab="tab" is-open>
            <template v-if="hiddenTabs.length > 0">
                <span class="inline-flex flex-none items-center gap-1.5 font-normal text-text-3">
                    <HiddenTabsCount :tabs="hiddenTabs" />
                </span>
            </template>
        </ChatTabLabel>
    </BaseButton>
</template>
