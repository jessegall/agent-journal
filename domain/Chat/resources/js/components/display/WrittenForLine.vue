<script setup lang="ts">
import { computed } from "vue";
import ChatAvatar from "./ChatAvatar.vue";
import type { ChatAuthorData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * Says which agent the words below it were written for.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agent: ChatAuthorData;
}>();

// ----------[ Computed ]----------

const words = computed(() => translate("chat.frontend.list.message.written_for", { name: props.agent.name }));
</script>

<template>
    <span class="flex items-center gap-[5px] text-badge text-text-3" data-chat-written-for>
        <ChatAvatar :author="agent" />
        <span class="truncate">{{ words }}</span>
    </span>
</template>
