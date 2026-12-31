<script setup lang="ts">
import { computed, nextTick, onMounted, useTemplateRef, watch } from "vue";
import FloatingWindow from "@components/layout/FloatingWindow.vue";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import { translate } from "@shared/translate";
import type { OpenChatData, OpenConversationData } from "@generated/types/chat";
import HeldConversation from "./HeldConversation.vue";
import OpenChatControls from "./OpenChatControls.vue";
import OpenChatSheet from "./OpenChatSheet.vue";
import OpenChatTitle from "./OpenChatTitle.vue";

/**
 * One chat over the page: a window among others, or a sheet on a phone. It stands in its place at once and shows the
 * conversation when that is read. One the viewer just opened takes the focus, so they can type; on a phone
 * that would cover it with the keyboard.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chatKey: string;
    chat: OpenChatData | null;
    conversation: OpenConversationData | null;
    position: WindowPosition;
    order: number;
    isInFront: boolean;
    isOnPhone: boolean;
    takesFocus: boolean;
}>();

const emit = defineEmits<{
    move: [position: WindowPosition];
    front: [];
    minimise: [];
    close: [];
    focused: [];
}>();

const SMALLEST = { width: 320, height: 360 };
const RESIZE_LABEL = translate("chat.frontend.dock.resize");

// ----------[ State ]----------

const held = useTemplateRef<InstanceType<typeof HeldConversation>>("held");

// ----------[ Computed ]----------

const placing = computed(() => {
    const { isOnPhone, position, order, isInFront } = props;

    return isOnPhone ? {} : { position, order, isInFront, smallest: SMALLEST, resizeLabel: RESIZE_LABEL };
});

// ----------[ Watchers ]----------

watch(() => props.conversation !== null && props.takesFocus, takeFocus);

// ----------[ Lifecycle ]----------

onMounted(takeFocus);

// ----------[ Methods ]----------

async function takeFocus(): Promise<void> {
    if (props.conversation === null || !props.takesFocus) return;

    await nextTick();
    if (!props.isOnPhone) held.value?.focusMessageBox();
    emit("focused");
}
</script>

<template>
    <component
        :is="isOnPhone ? OpenChatSheet : FloatingWindow"
        :title="chat?.label ?? translate('chat.frontend.open_chat.label')"
        v-bind="placing"
        :data-open-chat="chatKey"
        @update:position="emit('move', $event)"
        @minimise="emit('minimise')"
        @pointerdown.capture="emit('front')"
        @focusin="emit('front')"
    >
        <template #title><OpenChatTitle :chat="chat" :is-in-front="isInFront" /></template>
        <template #controls>
            <OpenChatControls :chat="chat" @minimise="emit('minimise')" @close="emit('close')" />
        </template>
        <HeldConversation ref="held" :chat-key="chatKey" :conversation="conversation ?? undefined" />
    </component>
</template>
