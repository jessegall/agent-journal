<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import type { ChatMessageEntryData, MessageExtensionData } from "@generated/types/chat";

/**
 * What other domains add to one message of a chat, each drawn by its own domain over the turn the message stands in and
 * without room of its own.
 */

// ----------[ Setup ]----------

defineProps<{
    extensions: MessageExtensionData[];
    message: ChatMessageEntryData;
}>();
</script>

<template>
    <component
        :is="pageComponent(extension.component)"
        v-for="extension in extensions"
        :key="extension.component.path"
        :extension="extension"
        :message="message"
    />
</template>
