<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import { translate } from "@shared/translate";
import type { PageActionData } from "@generated/types/core";
import ChatClosedLine from "./ChatClosedLine.vue";

/**
 * That a chat is in the archive, in place of the message box, with the button that takes it out.
 */

// ----------[ Setup ]----------

defineProps<{
    unarchive: PageActionData;
}>();

const ARCHIVED = translate("chat.frontend.display.chat_archived.archived");
</script>

<template>
    <ChatClosedLine :text="ARCHIVED" data-chat-archived>
        <PageActionButton :action="unarchive" />
    </ChatClosedLine>
</template>
