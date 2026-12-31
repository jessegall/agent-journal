<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, useTemplateRef, watch } from "vue";
import ChosenWordsButton from "@components/text/ChosenWordsButton.vue";
import ChosenWordsOffer from "@components/text/ChosenWordsOffer.vue";
import TextWordsOffers from "@components/text/TextWordsOffers.vue";
import type { TextCommentsData } from "@generated/types/comments";
import { quoteBetween, type QuotedWords } from "@shared/quotedWords";
import { translate } from "@shared/translate";
import { useChosenWords } from "@shared/useChosenWords";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import { useCardPlace } from "../../composables/useCardPlace";
import { useOpenedTalk } from "../../composables/useOpenedTalk";
import { useTextMarks } from "../../composables/useTextMarks";
import { NEW_TALK } from "../../openComment";
import { placeOfRange, readText } from "../../textMarks";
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

// ----------[ State ]----------

const growth = new ResizeObserver(() => placeOpened());
const card = useTemplateRef<HTMLElement>("card");

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);
const { chosen, words: chosenWords, letGo } = useChosenWords(() => props.text);
const { place, roomBelow, placeCard, showWords } = useCardPlace(() => props.frame ?? props.text);

const {
    talks,
    talk,
    key: cardKey,
    position,
    count,
    draft,
    isGone,
    isResolved,
    isTyped,
    open,
    write,
    step,
    showSent,
    close,
    resolve,
    undo,
} = useOpenedTalk(() => props.part.comments.comments, written);

const { markText, showMarks, wordRects, focusWords } = useTextMarks({
    text: () => props.text,
    source: () => props.source,
    talks: () => talks.value,
    written: () => written.value,
    openedKey: () => cardKey.value,
    isHeld: () => chosen.value !== null,
    onDrawn: placeOpened,
    onPressed: openPressed,
});

// ----------[ Computed ]----------

const isOffered = computed(() => !props.hasOwnButton && chosen.value !== null && cardKey.value === null);
const cardLabel = computed(() => (written.value === null ? props.part.title : translate("comments.frontend.text.new")));

// ----------[ Watchers ]----------

watch(chosen, followChoice, { flush: "post" });
watch([cardKey, () => props.text], ([key]) => showCard(key), { flush: "post" });
watch(card, followSize, { flush: "post" });

// ----------[ Lifecycle ]----------

onMounted(() => {
    document.addEventListener("pointerdown", pressOutside, true);
    document.addEventListener("keydown", pressKey, true);
});

onBeforeUnmount(() => {
    document.removeEventListener("pointerdown", pressOutside, true);
    document.removeEventListener("keydown", pressKey, true);
    growth.disconnect();
});

// ----------[ Methods ]----------

function followSize(element: HTMLElement | null): void {
    growth.disconnect();
    if (element !== null) growth.observe(element);
}

function placeOpened(): void {
    if (cardKey.value === null) return;

    const height = card.value?.offsetHeight ?? 0;

    if (isPhone.value) roomBelow.value = height;
    else placeCard(wordRects(cardKey.value), height);
}

function followChoice(range: Range | null): void {
    if (range === null) markText();
}

function startWriting(): void {
    if (chosen.value === null || props.text === null) return;

    const plain = readText(props.text);
    const words = placeOfRange(plain, chosen.value);

    letGo();
    write(words === null ? null : quoteBetween(plain.text, words.start, words.end));
}

async function showCard(key: string | null): Promise<void> {
    if (props.text === null) return;

    showMarks(key);

    if (key === null) {
        roomBelow.value = 0;

        return;
    }

    await nextTick();

    const element = card.value;

    placeOpened();
    await nextTick();
    showWords(wordRects(key), isPhone.value ? (element?.offsetHeight ?? 0) : 0);

    if (!element?.contains(document.activeElement)) element?.focus({ preventScroll: true });
}

function openPressed(key: string, event: Event): void {
    if (isTyped.value) return;

    event.preventDefault();
    open(key);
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
    if (cardKey.value === null || isPhone.value) return;

    if (card.value?.contains(event.target as Node)) return;

    closeUnlessTyped();
}

function pressKey(event: KeyboardEvent): void {
    if (event.key !== "Escape" || cardKey.value === null) return;

    event.stopPropagation();
    closeAndReturn();
}
</script>

<template>
    <ChosenWordsOffer
        :chosen="isOffered ? chosen : null"
        :frame="text"
    >
        <ChosenWordsButton
            icon="speech"
            :label="translate('comments.frontend.panel.comment')"
            data-comment-offer
            @choose="startWriting"
        />
        <TextWordsOffers :offers="part.offers ?? []" :words="chosenWords" @taken="letGo" />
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
                :key="cardKey ?? NEW_TALK"
                v-model:draft="draft"
                :talk="talk"
                :written="written"
                :is-resolved="isResolved"
                :is-gone="isGone"
                :position="position"
                :count="count"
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
