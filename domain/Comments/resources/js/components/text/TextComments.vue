<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import ChosenWordsOffer from "@components/text/ChosenWordsOffer.vue";
import TextWordsOffers from "@components/text/TextWordsOffers.vue";
import type { TextCommentsData } from "@generated/types/comments";
import { findQuote, quoteBetween, type QuotedWords } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import { useChosenWords } from "@shared/useChosenWords";
import { useMediaMatch } from "@shared/useMediaMatch";
import { quotedWordsOf } from "../../commentQuotes";
import { talksOf, type CommentTalk } from "../../commentTalks";
import { useCardPlace } from "../../composables/useCardPlace";
import { askedKey, openedKey, placedKeys } from "../../openComment";
import {
    clearMarks,
    drawMarks,
    keysAt,
    marksOf,
    placeOfRange,
    readText,
    showOpened,
    type TextMark,
} from "../../textMarks";
import CommentCard from "./CommentCard.vue";
import CommentCardFrame from "./CommentCardFrame.vue";

/**
 * The comments over the text they are about: a mark on their words that opens the talk under them, and a button under
 * words you choose that starts a new one. On a phone the button and the card stand at the bottom of the screen. The text
 * itself never changes.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    part: Pick<TextCommentsData, "title" | "comments"> & Partial<Pick<TextCommentsData, "offers">>;
    text: HTMLElement | null;
    frame?: HTMLElement | null;
    source?: string;
    values?: Record<string, string>;
    hasOwnButton?: boolean;
}>();

const written = defineModel<QuotedWords | null>("written", { default: null });

const NEW = "new";
const PHONE_SCREEN = "(max-width: 760px)";

// ----------[ State ]----------

const growth = new ResizeObserver(() => placeOpened());
const resolved = ref<CommentTalk | null>(null);
const drafts = ref<Record<string, string>>({});
const card = useTemplateRef<HTMLElement>("card");
let markedKeys: ReadonlySet<string> = new Set();
const form = useForm({});

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_SCREEN);
const { chosen, words: chosenWords, letGo } = useChosenWords(() => props.text);
const { place, roomBelow, placeCard, showWords } = useCardPlace(() => props.frame ?? props.text);

// ----------[ Computed ]----------

const talks = computed(() => talksOf(props.part.comments.comments).filter((talk) => talk.key !== resolved.value?.key));

const orderedTalks = computed(() => [
    ...placedKeys.value.flatMap((key) => talks.value.filter((talk) => talk.key === key)),
    ...talks.value.filter((talk) => talk.start.quote !== null && !placedKeys.value.includes(talk.key)),
    ...talks.value.filter((talk) => talk.start.quote === null),
]);

const openedTalk = computed(() => resolved.value ?? talks.value.find((talk) => talk.key === openedKey.value) ?? null);
const cardKey = computed(() => (written.value === null ? (openedTalk.value?.key ?? null) : NEW));
const position = computed(() => orderedTalks.value.findIndex((talk) => talk.key === cardKey.value) + 1);
const isOffered = computed(() => !props.hasOwnButton && chosen.value !== null && cardKey.value === null);

const isGone = computed(() => {
    const talk = openedTalk.value;

    return talk !== null && talk.start.quote !== null && !placedKeys.value.includes(talk.key);
});

const cardLabel = computed(() => (written.value === null ? props.part.title : translate("comments.frontend.text.new")));

const draft = computed({
    get: () => drafts.value[cardKey.value ?? NEW] ?? "",
    set: (words) => (drafts.value[cardKey.value ?? NEW] = words),
});

// ----------[ Watchers ]----------

watch([talks, written, () => props.text, () => props.source], markText, { flush: "post", immediate: true });
watch(() => props.text, listenTo, { immediate: true });
watch(chosen, followChoice, { flush: "post" });
watch([cardKey, () => props.text], ([key]) => showCard(key), { flush: "post" });
watch(card, followSize, { flush: "post" });

watch(openedKey, (key) => {
    if (key !== null) written.value = null;
    if (key !== resolved.value?.key) resolved.value = null;
});

// ----------[ Lifecycle ]----------

onMounted(() => {
    openedKey.value = askedKey() ?? openedKey.value;
    document.addEventListener("pointerdown", pressOutside, true);
    document.addEventListener("keydown", pressKey, true);
});

onBeforeUnmount(() => {
    document.removeEventListener("pointerdown", pressOutside, true);
    document.removeEventListener("keydown", pressKey, true);
    listenTo(null, props.text);
    growth.disconnect();

    if (openedTalk.value !== null) openedKey.value = null;
    if (props.text !== null) clearMarks(props.text);

    keepKeys([]);
});

// ----------[ Methods ]----------

function listenTo(text: HTMLElement | null, before: HTMLElement | null | undefined): void {
    before?.removeEventListener("click", pressWords);
    before?.removeEventListener("keydown", pressWordsWithKeys);
    text?.addEventListener("click", pressWords);
    text?.addEventListener("keydown", pressWordsWithKeys);
}

function markText(): void {
    if (props.text === null || chosen.value !== null) return;

    const focusedKey = keysAt(document.activeElement).at(0);

    clearMarks(props.text);

    const plain = readText(props.text);
    const marks = talks.value.flatMap((talk) => markOf(plain.text, talk.key, quotedWordsOf(talk.start)));

    marks.sort((one, other) => one.start - other.start || one.end - other.end);
    keepKeys(marks.map((mark) => mark.key));
    drawMarks(plain, [...marks, ...markOf(plain.text, NEW, written.value)]);
    showOpened(props.text, cardKey.value);

    if (focusedKey !== undefined) focusWords(focusedKey);
    placeOpened();
}

/** Follows the card as it grows, such as with a long comment, so that all of it stays in sight. */
function followSize(element: HTMLElement | null): void {
    growth.disconnect();
    if (element !== null) growth.observe(element);
}

function placeOpened(): void {
    if (cardKey.value === null) return;

    const height = card.value?.offsetHeight ?? 0;

    if (isPhone.value) roomBelow.value = height;
    else placeCard(wordRects(), height);
}

function keepKeys(keys: string[]): void {
    const others = placedKeys.value.filter((key) => !markedKeys.has(key));

    markedKeys = new Set(keys);
    placedKeys.value = [...others, ...keys];
}

function markOf(text: string, key: string, quoted: QuotedWords | null): TextMark[] {
    const words = quoted === null ? null : findQuote(text, quoted);

    return words === null ? [] : [{ key, ...words }];
}

function wordRects(): DOMRect[] {
    if (props.text === null || cardKey.value === null) return [];

    return marksOf(props.text, cardKey.value).flatMap((mark) => [...mark.getClientRects()]);
}

function focusWords(key: string): void {
    if (props.text === null) return;

    const marks = marksOf(props.text, key);

    (marks.find((mark) => mark.tabIndex === 0) ?? marks.at(0))?.focus({ preventScroll: true });
}

function followChoice(range: Range | null): void {
    if (range === null) markText();
}

function startWriting(): void {
    if (chosen.value === null || props.text === null) return;

    const plain = readText(props.text);
    const words = placeOfRange(plain, chosen.value);

    letGo();
    openedKey.value = null;
    written.value = words === null ? null : quoteBetween(plain.text, words.start, words.end);
}

async function showCard(key: string | null): Promise<void> {
    if (props.text === null) return;

    showOpened(props.text, key);

    if (key === null) {
        roomBelow.value = 0;

        return;
    }

    await nextTick();

    const element = card.value;

    placeOpened();
    await nextTick();
    showWords(wordRects(), isPhone.value ? (element?.offsetHeight ?? 0) : 0);

    if (!element?.contains(document.activeElement)) element?.focus({ preventScroll: true });
}

function pressWords(event: MouseEvent): void {
    const hasChoice = window.getSelection()?.isCollapsed === false;
    const isLink = event.target instanceof Element && event.target.closest("a") !== null;

    if (!hasChoice && !isLink) openWords(event);
}

function pressWordsWithKeys(event: KeyboardEvent): void {
    if (event.key === "Enter" || event.key === " ") openWords(event);
}

function openWords(event: Event): void {
    const key = keysAt(event.target).find((candidate) => candidate !== NEW);
    const isWriting = cardKey.value !== null && draft.value.trim() !== "";

    if (key === undefined || isWriting) return;

    event.preventDefault();
    openedKey.value = key;
}

function step(by: number): void {
    const count = orderedTalks.value.length;

    openedKey.value = orderedTalks.value[(position.value - 1 + by + count) % count].key;
}

function showSent(): void {
    const sent = talks.value.findLast((talk) => talk.start.quote === written.value?.words);

    written.value = null;
    openedKey.value = sent?.key ?? null;
}

function close(): void {
    delete drafts.value[cardKey.value ?? NEW];
    written.value = null;
    resolved.value = null;
    openedKey.value = null;
}

function closeAndReturn(): void {
    const key = cardKey.value;

    close();

    if (key !== null) focusWords(key);
}

function closeUnlessTyped(): void {
    if (draft.value.trim() === "") close();
}

function pressOutside(event: PointerEvent): void {
    if (cardKey.value === null || isPhone.value || card.value?.contains(event.target as Node)) return;

    closeUnlessTyped();
}

function pressKey(event: KeyboardEvent): void {
    if (event.key !== "Escape" || cardKey.value === null) return;

    event.stopPropagation();
    closeAndReturn();
}

function resolve(): void {
    const talk = openedTalk.value;

    if (!talk?.start.resolveHref || form.processing) return;

    resolved.value = talk;
    form.post(talk.start.resolveHref, {
        preserveState: true,
        preserveScroll: true,
        onError: () => (resolved.value = null),
    });
}

function undo(): void {
    const reopenHref = resolved.value?.start.reopenHref;

    if (!reopenHref || form.processing) return;

    form.post(reopenHref, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => (resolved.value = null),
    });
}
</script>

<template>
    <ChosenWordsOffer
        :chosen="isOffered ? chosen : null"
        :frame="text"
        icon="speech"
        :label="translate('comments.frontend.panel.comment')"
        data-comment-offer
        @choose="startWriting"
    >
        <template #after>
            <TextWordsOffers :offers="part.offers ?? []" :words="chosenWords" @taken="letGo" />
        </template>
    </ChosenWordsOffer>
    <div :style="{ height: `${roomBelow}px` }" aria-hidden="true" />
    <CommentCardFrame
        :is-open="cardKey !== null"
        :is-phone="isPhone"
        :label="cardLabel"
        :place="place"
        :starts-writing="written !== null"
        @close="closeUnlessTyped"
    >
        <div ref="card" tabindex="-1" class="flex flex-col outline-none" data-comment-card>
            <CommentCard
                :key="cardKey ?? NEW"
                v-model:draft="draft"
                :talk="openedTalk"
                :written="written"
                :is-resolved="resolved !== null"
                :is-gone="isGone"
                :position="position"
                :count="orderedTalks.length"
                :send-href="part.comments.sendHref"
                :values="values"
                @step="step"
                @resolve="resolve"
                @undo="undo"
                @close="closeAndReturn"
                @sent="showSent"
            />
        </div>
    </CommentCardFrame>
</template>
