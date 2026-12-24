<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import { useOpenChats } from "../composables/useOpenChats";

/**
 * Chat's part of the actions above the pages of the side bar: Open chat, over the page the viewer is on.
 */

// ----------[ Setup ]----------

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
    <IconButton
        icon="speech"
        :label="LABEL"
        :tooltip-text="`${LABEL}  ${SHORTCUT}`"
        haspopup="dialog"
        data-open-chat-button
        @click="openChooser"
    />
</template>
