<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import { CommentCard, CommentCardFrame } from "@domain/comments/exports/commentCard";
import { translate } from "@shared/translate";
import type { QuotedWords } from "@shared/quotedWords";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import type { CodeChatData, CodeWordsData } from "@generated/types/code";

/**
 * The card at lines of a file: where a comment is written and sent into the chat of the editor, and the
 * talk about them with the answers, Resolve and the way to the other comments. With no chat chosen it asks for one first
 * and then sends, so what was typed is not lost.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    talk: { key: string; start: CodeWordsData; answers: CodeWordsData[] } | null;
    written: QuotedWords | null;
    isResolved: boolean;
    isGone: boolean;
    position: number;
    count: number;
    values: Record<string, string | number | null>;
    chat: CodeChatData | null;
    sendHref: string;
    place: Record<string, string>;
    withChat: (work: () => void) => void;
}>();

const emit = defineEmits<{
    step: [by: number];
    resolve: [];
    undo: [];
    close: [];
    sent: [];
}>();

const draft = defineModel<string>("draft", { default: "" });

// ----------[ State ]----------

const card = useTemplateRef<HTMLElement>("card");

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);

// ----------[ Computed ]----------

const note = computed(() => {
    const name = props.chat?.agentName ?? props.chat?.label;

    return name === undefined ? undefined : translate("code.frontend.chosen.to", { name });
});

const sent = computed(() => ({ ...props.values, inbox: props.chat?.inboxId ?? "" }));

// ----------[ Lifecycle ]----------

onMounted(() => document.addEventListener("pointerdown", pressOutside, true));
onBeforeUnmount(() => document.removeEventListener("pointerdown", pressOutside, true));

// ----------[ Methods ]----------

function holdsFor(send: () => void): boolean {
    if (props.chat !== null) return false;

    props.withChat(() => void nextTick(send));

    return true;
}

function pressOutside(event: PointerEvent): void {
    const target = event.target as HTMLElement;

    if (isPhone.value || card.value?.contains(target) || target.closest("[role=dialog], [data-line-count]")) return;

    if (draft.value.trim() === "") emit("close");
}
</script>

<template>
    <CommentCardFrame
        is-open
        :is-phone="isPhone"
        :label="translate('comments.frontend.text.new')"
        :place="place"
        :starts-writing="written !== null"
        @close="emit('close')"
    >
        <div
            ref="card"
            tabindex="-1"
            class="flex flex-col outline-none"
            :style="{ maxHeight: place.maxHeight }"
            data-line-card
            @keydown.esc="emit('close')"
        >
            <CommentCard
                v-model:draft="draft"
                :talk="talk"
                :written="null"
                :is-resolved="isResolved"
                :is-gone="isGone"
                :position="position"
                :count="count"
                :send-href="sendHref"
                :values="sent"
                :note="note"
                :holds-for="holdsFor"
                @step="(by: number) => emit('step', by)"
                @resolve="emit('resolve')"
                @undo="emit('undo')"
                @close="emit('close')"
                @sent="emit('sent')"
            />
        </div>
    </CommentCardFrame>
</template>
