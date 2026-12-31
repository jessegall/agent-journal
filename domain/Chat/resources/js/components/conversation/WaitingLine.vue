<script setup lang="ts">
import IconText from "@components/text/IconText.vue";
import { translate } from "@shared/translate";
import type { ChatMessageEntryData } from "@generated/types/chat";

/** What the viewer's message waits for, shown under it; nothing for one that waits for nothing. */

// ----------[ Setup ]----------

defineProps<{
    delivery: ChatMessageEntryData["delivery"];
    isWaitingElsewhere: boolean;
}>();

const WAITING = translate("chat.frontend.connection.waiting");
</script>

<template>
    <template v-if="isWaitingElsewhere || delivery.state === 'waiting'">
        <IconText
            icon="clock"
            :text="isWaitingElsewhere ? WAITING : delivery.label"
            class="text-badge text-text-3"
            data-chat-waiting
        />
    </template>
</template>
