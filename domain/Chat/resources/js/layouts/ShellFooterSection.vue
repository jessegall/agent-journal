<script setup lang="ts">
import SidebarRow from "@components/shell/SidebarRow.vue";
import { keyLabel } from "@shared/keyLabel";
import { translate } from "@shared/translate";
import { useOpenChats } from "../composables/useOpenChats";

/**
 * Chat's part of the foot of the sidebar: Open chat, over the page the viewer is on.
 */

// ----------[ Setup ]----------

defineProps<{
    isMini?: boolean;
}>();

const emit = defineEmits<{
    opened: [];
}>();

const LABEL = translate("chat.frontend.open_chat.label");
const SHORTCUT = translate("chat.frontend.open_chat.shortcut");

// ----------[ Composables ]----------

const { isChooserOpen } = useOpenChats();

// ----------[ Methods ]----------

function openChooser(): void {
    isChooserOpen.value = true;
    emit("opened");
}
</script>

<template>
    <SidebarRow
        icon="float"
        :label="LABEL"
        :is-mini="isMini"
        :title="`${LABEL}  ${keyLabel(SHORTCUT)}`"
        :class="isMini ? 'w-8' : 'max-[760px]:flex-1'"
        aria-haspopup="dialog"
        data-open-chat-button
        @click="openChooser"
    />
</template>
