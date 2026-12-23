<script setup lang="ts">
import { ref, watch } from "vue";
import ChosenWordsOffer from "@components/text/ChosenWordsOffer.vue";
import { translate } from "@shared/translate";
import { useChosenWords } from "@shared/useChosenWords";

/**
 * The button under words someone chose in one message of a conversation, which quotes them. Words of two messages, or
 * beside the text of a message, offer nothing.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    log: HTMLElement | null;
}>();

const emit = defineEmits<{
    quote: [messageId: string, words: string];
}>();

const MESSAGE = "[data-chat-message]";
const TEXT = "[data-message-text]";
const ID_PREFIX = "message-";

// ----------[ State ]----------

const words = ref("");

// ----------[ Composables ]----------

const { chosen, letGo } = useChosenWords(messageTextOf);

// ----------[ Watchers ]----------

watch(chosen, keepWords, { flush: "sync" });

// ----------[ Methods ]----------

function messageTextOf(range: Range): HTMLElement | null {
    const { startContainer } = range;
    const text = elementOf(startContainer)?.closest<HTMLElement>(TEXT) ?? null;

    return text !== null && messageOf(text) !== null && props.log?.contains(text) ? text : null;
}

function messageOf(text: Element): HTMLElement | null {
    return text.closest<HTMLElement>(MESSAGE);
}

function elementOf(node: Node): Element | null {
    return node instanceof Element ? node : node.parentElement;
}

function keepWords(range: Range | null): void {
    words.value = range === null ? "" : String(window.getSelection()).trim();
}

function quote(): void {
    const text = chosen.value === null ? null : messageTextOf(chosen.value);
    const message = text === null ? null : messageOf(text);
    const quoted = words.value;

    letGo();

    if (message !== null) emit("quote", message.id.slice(ID_PREFIX.length), quoted);
}
</script>

<template>
    <ChosenWordsOffer
        :chosen="words === '' ? null : chosen"
        :frame="log"
        icon="quote"
        :label="translate('chat.frontend.conversation.quote_offer.quote')"
        data-quote-offer
        @choose="quote"
    />
</template>
