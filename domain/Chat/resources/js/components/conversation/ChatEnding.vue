<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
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
    <div class="flex flex-col items-center gap-5 pt-2 pb-6" data-chat-ending>
        <p
            class="m-0 flex w-full items-center gap-3 text-small text-text-3 before:h-px before:flex-1 before:bg-line after:h-px after:flex-1 after:bg-line"
        >
            {{ line }}
        </p>
        <SecondaryButton @click="open(ending.dialog, { title: ending.actionLabel })">
            {{ ending.actionLabel }}
        </SecondaryButton>
    </div>
</template>
