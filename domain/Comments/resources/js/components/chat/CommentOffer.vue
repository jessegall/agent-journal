<script setup lang="ts">
import ChosenWordsButton from "@components/text/ChosenWordsButton.vue";
import { quoteBetween } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import { writtenOnMessage } from "../../messageComment";
import { openedKey } from "../../openComment";
import { placeOfRange, readText } from "../../textMarks";

/**
 * Comment beside the words someone chose in a message, which starts a comment on them. Words typed in the message field
 * offer nothing.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    message: { id: string } | null;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    taken: [];
}>();

// ----------[ Methods ]----------

function startWriting(): void {
    const selection = window.getSelection();
    const messageId = props.message?.id;
    const text = document.querySelector<HTMLElement>(`#message-${messageId} [data-message-text]`);

    if (messageId === undefined || text === null || !selection?.rangeCount) return;

    const plain = readText(text);
    const position = placeOfRange(plain, selection.getRangeAt(0));
    const words = position === null ? null : quoteBetween(plain.text, position.start, position.end);

    emit("taken");
    openedKey.value = null;
    writtenOnMessage.value = words === null ? null : { messageId, words };
}
</script>

<template>
    <template v-if="message">
        <ChosenWordsButton
            icon="speech"
            :label="translate('comments.frontend.panel.comment')"
            data-comment-message
            @choose="startWriting"
        />
    </template>
</template>
