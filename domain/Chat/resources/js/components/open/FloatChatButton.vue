<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useOpenChats } from "../../composables/useOpenChats";

/**
 * On the page of a chat: Undock keeps the chat open over every page the viewer goes to, and Dock ends that.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chatKey: string;
}>();

const DOCK_LABEL = translate("chat.frontend.open_chat.dock");
const UNDOCK_LABEL = translate("chat.frontend.open_chat.undock");

// ----------[ Composables ]----------

const { isOpen, open, close } = useOpenChats();

// ----------[ Computed ]----------

const floats = computed(() => isOpen(props.chatKey));

// ----------[ Methods ]----------

function toggle(): void {
    if (floats.value) close(props.chatKey);
    else open(props.chatKey);
}
</script>

<template>
    <SecondaryButton size="small" class="max-[760px]:hidden" data-float-chat @click="toggle">
        <Icon :name="floats ? 'dock' : 'float'" size="md" />
        {{ floats ? DOCK_LABEL : UNDOCK_LABEL }}
    </SecondaryButton>
</template>
