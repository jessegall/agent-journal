<script setup lang="ts">
import { computed, provide, useTemplateRef } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { OpenConversationData } from "@generated/types/chat";
import { conversationHost } from "../../conversationHost";
import ChatConversation from "../../exports/ChatConversation.vue";

/**
 * A conversation the browser tab holds, shown over or beside a page that is not its own, such as in a window or a panel.
 * A spinner stands in its place until it is read, and the slot `gone` once it can no longer be read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chatKey: string;
    conversation: OpenConversationData | null | undefined;
}>();

defineSlots<{
    gone?: () => unknown;
}>();

// ----------[ State ]----------

const content = useTemplateRef<HTMLElement>("content");
const shownConversation = useTemplateRef<InstanceType<typeof ChatConversation>>("shownConversation");

// ----------[ Computed ]----------

const isGone = computed(() => props.conversation === null);

// ----------[ Lifecycle ]----------

provide(conversationHost, {
    isWindow: true,
    nameOf: (value) => `openConversations.${props.chatKey}.${value}`,
    holds: (element) => content.value?.contains(element) ?? false,
});

// ----------[ Methods ]----------

function focusMessageBox(): void {
    shownConversation.value?.focusMessageBox();
}

// ----------[ Exports ]----------

defineExpose({
    focusMessageBox,
});
</script>

<template>
    <div ref="content" class="flex h-full min-h-0 flex-col" :aria-busy="conversation === undefined">
        <template v-if="conversation">
            <ChatConversation ref="shownConversation" :key="chatKey" v-bind="conversation" />
        </template>
        <template v-else-if="isGone">
            <slot name="gone" />
        </template>
        <template v-else>
            <Spinner size="md" class="m-auto text-text-3" />
        </template>
    </div>
</template>
