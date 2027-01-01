<script setup lang="ts">
import { nextTick, shallowRef, useTemplateRef, watch } from "vue";
import { EditorView } from "@codemirror/view";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import CodeLines from "@components/code/CodeLines.vue";
import { openLines } from "@components/code/codeFolds";
import type { ChosenCode, CodeLookup, CodePlace } from "@components/code/codePlace";
import { foldsKey } from "@components/code/keptFolds";
import type { CodeChatData, CodeWordsData } from "@generated/types/code";
import type { TextWordsOfferData } from "@generated/types/core";
import { linesOf, quotedLines, type ChosenLines as Lines } from "../../codeLines";
import { plainOfFile, quoteOfLines } from "../../codeMarks";
import { useLineTalks } from "../../composables/useLineTalks";
import ChosenLines from "../comment/ChosenLines.vue";
import LineCard from "../comment/LineCard.vue";

/**
 * The code of the file in front, with its comments marked. Lines chosen in it are quoted, made a task, commented on or
 * asked about, and a press on a mark opens the talk about its lines. Quote and Ask put the lines in the message box of
 * the chat, and Ask the cursor behind them.
 */

// ----------[ Types ]----------

type Writing = { values: Record<string, string | number | null> };

// ----------[ Setup ]----------

const props = defineProps<{
    path: string;
    name: string;
    text: string;
    address: string;
    quoteSource: string;
    focusLine: number | null;
    offers: TextWordsOfferData[];
    comments: CodeWordsData[];
    chat: CodeChatData | null;
    sendHref: string | null;
    withChat: (work: (chat: CodeChatData) => void) => void;
    say: (words: string, asks: boolean) => void;
}>();

const emit = defineEmits<{
    place: [place: CodePlace];
    lookup: [asked: CodeLookup];
}>();

const CARD_WIDTH = 360;
const CARD_GAP = 6;
const CARD_ROOM = 400;
const LEAST_ROOM = 220;
const FIRST_PLACE = { left: "48px", top: "48px" };

// ----------[ State ]----------

const box = useTemplateRef<HTMLElement>("box");
const view = shallowRef<EditorView | null>(null);
const writing = shallowRef<Writing | null>(null);
const place = shallowRef<Record<string, string>>(FIRST_PLACE);

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);

const {
    talk,
    key: cardKey,
    position,
    count,
    draft,
    isGone,
    isResolved,
    written,
    looks,
    linesOfKey,
    open,
    openAt,
    write,
    step,
    showSent,
    close,
    resolve,
    undo,
} = useLineTalks(
    () => props.comments.filter((comment) => comment.path === props.path),
    () => props.text,
);

// ----------[ Watchers ]----------

watch(cardKey, showAtTalk);

// ----------[ Methods ]----------

function chosenOf(chosen: ChosenCode): Lines {
    const { firstLine, lastLine, text } = chosen;

    return linesOf(props.path, props.text, firstLine, lastLine, text);
}

function blockOf(chosen: ChosenCode): string {
    return quotedLines(props.quoteSource, chosenOf(chosen));
}

function quote(chosen: ChosenCode, asks: boolean): void {
    const block = blockOf(chosen);

    chosen.letGo();
    props.say(`${block}\n\n`, asks);
}

function startComment(chosen: ChosenCode): void {
    const lines = chosenOf(chosen);
    const quoted = quoteOfLines(plainOfFile(props.text), lines);

    place.value = placeBy(chosen.range.getBoundingClientRect());
    writing.value = {
        values: {
            block: quotedLines(props.quoteSource, lines, true),
            path: lines.path,
            firstLine: lines.firstLine,
            code: lines.code,
            isQuestion: 0,
            quote: quoted?.words ?? null,
            quoteBefore: quoted?.before ?? null,
            quoteAfter: quoted?.after ?? null,
            quoteStart: quoted?.start ?? null,
        },
    };
    chosen.letGo();
    write(quoted ?? { words: "", before: "", after: "", start: 0 });
}

async function showAtTalk(key: string | null): Promise<void> {
    const shown = view.value;
    const lines = key === null || written.value !== null ? null : linesOfKey(key);

    if (shown === null || lines === null) return;

    openLines(shown, lines.firstLine, lines.lastLine);

    const { from } = shown.state.doc.line(Math.min(lines.firstLine, shown.state.doc.lines));
    const { to } = shown.state.doc.line(Math.min(lines.lastLine, shown.state.doc.lines));

    const at = isPhone.value ? "start" : "nearest";

    shown.dispatch({ effects: EditorView.scrollIntoView(to, { y: at }) });
    await nextTick();
    shown.requestMeasure({
        read: () => ({ first: shown.coordsAtPos(from), last: shown.coordsAtPos(to) }),
        write: ({ first, last }) => {
            if (last) place.value = placeBy({ left: last.left, top: (first ?? last).top, bottom: last.bottom });
        },
    });
}

function placeBy(words: { left: number; top: number; bottom: number }): Record<string, string> {
    const frame = box.value!.getBoundingClientRect();
    const floor = Math.min(frame.bottom, window.innerHeight);
    const left = `${Math.max(0, Math.min(words.left - frame.left, frame.width - CARD_WIDTH))}px`;
    const below = floor - words.bottom - 2 * CARD_GAP;
    const above = words.top - frame.top - 2 * CARD_GAP;

    if (below >= CARD_ROOM || (below >= above && below >= LEAST_ROOM)) {
        return { left, top: `${words.bottom - frame.top + CARD_GAP}px`, maxHeight: `${below}px` };
    }

    if (above >= LEAST_ROOM) {
        return { left, bottom: `${frame.bottom - words.top + CARD_GAP}px`, maxHeight: `${above}px` };
    }

    return { left, top: `${CARD_GAP}px`, maxHeight: `${floor - frame.top - 2 * CARD_GAP}px` };
}
</script>

<template>
    <div ref="box" class="relative h-full">
        <CodeLines
            class="h-full"
            :code="text"
            :file-name="name"
            :label="path"
            :looks="looks"
            :focus-line="focusLine"
            :folds-key="foldsKey(address, path)"
            is-whole
            @ready="(ready: EditorView) => (view = ready)"
            @place="(at) => emit('place', at)"
            @count="openAt"
            @lookup="(asked) => emit('lookup', asked)"
        >
            <template #chosen="chosen">
                <template v-if="!cardKey">
                    <ChosenLines
                        :chosen="chosen"
                        :offers="offers"
                        :words="blockOf(chosen)"
                        :has-chats="Boolean(sendHref)"
                        @quote="quote(chosen, false)"
                        @comment="startComment(chosen)"
                        @ask="quote(chosen, true)"
                        @taken="chosen.letGo()"
                    />
                </template>
            </template>
        </CodeLines>
        <template v-if="cardKey && sendHref">
            <LineCard
                :key="cardKey"
                v-model:draft="draft"
                :talk="written ? null : talk"
                :written="written"
                :is-resolved="isResolved"
                :is-gone="isGone"
                :position="position"
                :count="count"
                :values="writing?.values ?? {}"
                :chat="chat"
                :send-href="sendHref"
                :place="place"
                :with-chat="(work) => withChat(work)"
                @step="step"
                @resolve="resolve"
                @undo="undo"
                @close="close"
                @sent="showSent"
            />
        </template>
    </div>
</template>
