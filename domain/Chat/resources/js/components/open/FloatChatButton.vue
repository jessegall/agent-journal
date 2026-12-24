<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import { useOpenChats } from "../../composables/useOpenChats";

/**
 * On the page of a chat: Undock opens the chat over every page from now on, and Dock ends that. A phone has it in the
 * menu of the sidebar alone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chatKey: string;
}>();

const DOCK_LABEL = translate("chat.frontend.open_chat.dock");
const UNDOCK_LABEL = translate("chat.frontend.open_chat.undock");

// ----------[ Composables ]----------

const { isOpen, undock, close } = useOpenChats();

// ----------[ Computed ]----------

const floats = computed(() => isOpen(props.chatKey));

// ----------[ Methods ]----------

function toggle(): void {
    if (floats.value) return close(props.chatKey);

    undock(props.chatKey);
}
</script>

<template>
    <IconButton
        round
        size="lg"
        :icon="floats ? 'dock' : 'float'"
        :label="floats ? DOCK_LABEL : UNDOCK_LABEL"
        :pressed="floats"
        class="max-[760px]:hidden"
        data-float-chat
        @click="toggle"
    />
</template>
