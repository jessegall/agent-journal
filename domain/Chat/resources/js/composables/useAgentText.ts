import { router } from "@inertiajs/vue3";
import { computed, ref, watch, type ComputedRef } from "vue";
import { useViewerEvent } from "@shared/useViewerEvent";
import type { ChatAgentTextData, ChatShowPage } from "@generated/types/chat";

const WORDS_WRITTEN = ".ChatAgentWordsWritten";

/** The command an agent opens a reply with, also while it is still being written. */
const REPLY_COMMAND = /!\[(reply:[^\]]*(\]\s*|$)|[a-z]*$)/g;

/** Where one sentence stops and the next begins. */
const SENTENCE_BREAK = /(?<=[.!?:])\s+|\n+/;

/** How a whole sentence ends, so the line changes a sentence at a time. */
const SENTENCE_END = /[.!?:]\s*$/;

type WordsWritten = { inboxId: string; words: ChatAgentTextData };

/**
 * What the chat's agent is writing, as the words come in: the last whole sentence of what it thinks, or its reply so
 * far. The reply stays until its message shows in the chat.
 */
export function useAgentText(
    props: Required<Pick<ChatShowPage, "conversation">> & Partial<Pick<ChatShowPage, "agentText" | "agentBar">>,
    newestOthersId: () => string | undefined,
): { thought: ComputedRef<string>; reply: ComputedRef<string> } {
    const text = ref<ChatAgentTextData | null>(props.agentText ?? null);
    const missed: ChatAgentTextData[] = [];
    let isReading = false;

    const thought = computed(() => (text.value?.type === "thinking" ? lastSentenceOf(text.value.words) : ""));
    const reply = computed(() =>
        text.value?.type === "reply" ? text.value.words.replace(REPLY_COMMAND, "").trim() : "",
    );

    function lastSentenceOf(words: string): string {
        const sentences = words.replaceAll("*", "").split(SENTENCE_BREAK).filter(Boolean);

        return (sentences.findLast((sentence) => SENTENCE_END.test(sentence)) ?? sentences.at(-1) ?? "").trim();
    }

    function take({ inboxId, words }: WordsWritten): void {
        if (inboxId === props.conversation.key) add(words);
    }

    function add(words: ChatAgentTextData): void {
        const held = text.value;

        if (words.position === 1) {
            text.value = words;
        } else if (held?.number === words.number && held.position >= words.position - 1) {
            if (held.position < words.position) text.value = { ...words, words: held.words + words.words };
        } else {
            missed.push(words);
            readAgain();
        }
    }

    function readAgain(): void {
        if (isReading) return;

        isReading = true;
        router.reload({
            only: ["agentText"],
            preserveErrors: true,
            onFinish: () => {
                isReading = false;
                missed.splice(0).forEach(add);
            },
        });
    }

    function forget(): void {
        text.value = null;
    }

    function takeRead(read: ChatAgentTextData | null | undefined): void {
        if (!read) {
            if (text.value?.type === "thinking") forget();

            return;
        }

        if (!isBehind(read)) text.value = read;
    }

    function isBehind(read: ChatAgentTextData): boolean {
        return text.value?.number === read.number && text.value.position > read.position;
    }

    watch(() => props.agentText, takeRead);
    watch(() => props.conversation.key, forget);
    watch(newestOthersId, forget);

    useViewerEvent(WORDS_WRITTEN, take);

    return { thought, reply };
}
