<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ChatClosedLine from "./ChatClosedLine.vue";
import type { ChatEndingData } from "@generated/types/chat";
import { messageTime } from "@shared/format";
import { useDialog } from "@shared/useDialog";
import { useNow } from "@shared/useNow";

/**
 * How a shared chat ended, in place of the message box, with the button that starts a new one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    ending: ChatEndingData;
}>();

// ----------[ Composables ]----------

const now = useNow();
const { open } = useDialog();

// ----------[ Computed ]----------

const line = computed(() =>
    props.ending.at === null ? props.ending.text : `${props.ending.text} · ${messageTime(props.ending.at, now.value)}`,
);
</script>

<template>
    <ChatClosedLine :text="line" data-chat-ending>
        <SecondaryButton @click="open(ending.dialog, { title: ending.actionLabel })">
            {{ ending.actionLabel }}
        </SecondaryButton>
    </ChatClosedLine>
</template>
