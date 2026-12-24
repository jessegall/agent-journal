<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { ChatHeldMessageData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * Says under a message from elsewhere that no agent answers it before the user lets it, with the button that does.
 */

// ----------[ Setup ]----------

defineProps<{
    held: ChatHeldMessageData;
}>();
</script>

<template>
    <div class="flex items-center gap-2 self-start text-small text-tone-warn" data-chat-held>
        <span>{{ translate("chat.frontend.connection.waiting_for_you") }}</span>
        <PageActionButton :action="held.answer" />
    </div>
</template>
