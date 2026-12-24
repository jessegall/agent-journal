<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, shallowRef, useTemplateRef } from "vue";
import type { QuotedWords } from "@shared/quotedWords";
import type { MessageCommentsData } from "@generated/types/comments";
import { writtenOnMessage } from "../../messageComment";
import TextComments from "../text/TextComments.vue";

/**
 * The comments on one message of a chat over the words they are about. A message without any draws nothing, until someone
 * writes the first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    extension: MessageCommentsData;
    message: { id: string; text: string };
}>();

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");
const text = shallowRef<HTMLElement | null>(null);

// ----------[ Computed ]----------

const panel = computed(() => {
    const { title, comments } = props.extension;
    const onMessage = comments.comments.filter(({ messageId }) => messageId === props.message.id);

    return { title, comments: { ...comments, comments: onMessage } };
});

const written = computed({
    get: () => (writtenOnMessage.value?.messageId === props.message.id ? writtenOnMessage.value.words : null),
    set: writeOn,
});

const isShown = computed(() => written.value !== null || panel.value.comments.comments.length > 0);

// ----------[ Lifecycle ]----------

onMounted(() => {
    text.value = document.querySelector<HTMLElement>(`#message-${props.message.id} [data-message-text]`);
});

onBeforeUnmount(() => {
    written.value = null;
});

// ----------[ Methods ]----------

function writeOn(words: QuotedWords | null): void {
    if (words !== null) writtenOnMessage.value = { messageId: props.message.id, words };
    else if (written.value !== null) writtenOnMessage.value = null;
}
</script>

<template>
    <div ref="frame" class="pointer-events-none absolute inset-0">
        <template v-if="isShown">
            <TextComments
                v-model:written="written"
                :part="panel"
                :text="text"
                :frame="frame"
                :source="message.text"
                :values="{ messageId: message.id }"
                has-own-button
            />
        </template>
    </div>
</template>
