<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, useTemplateRef, watch } from "vue";
import type { OpenChatsPropsData } from "@generated/types/chat";
import HeldConversation from "../components/open/HeldConversation.vue";
import { isWholeConversation } from "../composables/useOpenChatReads";
import { useOpenChats } from "../composables/useOpenChats";

/**
 * The conversation of one chat in a panel of a page that is not its own. It is read and kept live as that of a floating
 * window is, only while the panel shows it, and no window of the same chat stands beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chatKey: string;
    /** Each higher number puts the cursor in the message box, as soon as that is there. */
    focusRequest: number;
}>();

defineSlots<{
    gone?: () => unknown;
}>();

// ----------[ State ]----------

const held = useTemplateRef<InstanceType<typeof HeldConversation>>("held");
let answeredRequest = 0;

// ----------[ Composables ]----------

const page = usePage<OpenChatsPropsData>();
const { holdInPanel } = useOpenChats();

// ----------[ Computed ]----------

const conversation = computed(() => {
    const read = page.props.openConversations?.[props.chatKey];

    return read !== undefined && isWholeConversation(read) ? read : undefined;
});

// ----------[ Watchers ]----------

watch(() => props.chatKey, holdInPanel, { immediate: true });
watch([() => props.focusRequest, () => Boolean(conversation.value)], takeFocus, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => holdInPanel(null));

// ----------[ Methods ]----------

async function takeFocus(): Promise<void> {
    if (!conversation.value || props.focusRequest <= answeredRequest) return;

    answeredRequest = props.focusRequest;
    await nextTick();
    held.value?.focusMessageBox();
}
</script>

<template>
    <HeldConversation ref="held" :chat-key="chatKey" :conversation="conversation">
        <template #gone><slot name="gone" /></template>
    </HeldConversation>
</template>
