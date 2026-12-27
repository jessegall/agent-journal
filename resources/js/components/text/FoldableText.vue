<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useFoldedText } from "@shared/useFoldedText";

/** Text that opens from its folded form with a labelled chevron. */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        text: string;
        look: "compact" | "plain" | "page";
        shownLines?: number;
        contentTag?: "div" | "p";
        contentAttributes?: Record<string, string>;
        buttonAttributes?: Record<string, string>;
        icon?: "caret" | "chevron-down";
        iconAfter?: boolean;
        minimumHidden?: number;
    }>(),
    {
        contentTag: "div",
        icon: "chevron-down",
        minimumHidden: 1,
        shownLines: 2,
    },
);

const LOOKS = {
    compact: {
        folded: "folded-to-lines",
        content:
            "mt-1 text-small leading-[1.55] [&_.rich-text]:text-small [&_.rich-text]:leading-[1.55] [&_.text-body]:text-small [overflow-wrap:anywhere]",
        button: "relative mt-0.5 -ml-1 flex h-6 items-center gap-1 rounded-control px-1 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9",
    },
    plain: {
        folded: "line-clamp-3",
        content: "leading-[1.55] whitespace-pre-line [overflow-wrap:anywhere]",
        button: "mt-1.75 -mb-0.75 -ml-0.75 flex h-6 items-center gap-1.25 justify-self-start rounded-control pr-1.5 pl-0.75 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9",
    },
    page: {
        folded: "folded-text",
        content: "",
        button: "mt-2 inline-flex items-center gap-1 text-small text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus",
    },
};

// ----------[ State ]----------

const isOpen = ref(false);
const content = useTemplateRef<HTMLElement>("content");

// ----------[ Composables ]----------

const { folded, content: contentLook, button: buttonLook } = LOOKS[props.look];
const { lines, isLong } = useFoldedText(content, () => props.text, folded, props.minimumHidden);
</script>

<template>
    <div>
        <component
            :is="contentTag"
            ref="content"
            :class="[contentLook, { [folded]: isLong && !isOpen }]"
            :style="{ '--shown-lines': shownLines }"
            v-bind="contentAttributes"
            @focusin="isOpen = true"
        >
            <slot />
        </component>
        <template v-if="isLong">
            <BaseButton :class="buttonLook" :aria-expanded="isOpen" v-bind="buttonAttributes" @click="isOpen = !isOpen">
                <template v-if="!iconAfter">
                    <Icon :name="icon" :size="12" :class="{ 'rotate-180': isOpen }" />
                </template>
                <slot name="label" :open="isOpen" :lines="lines" />
                <template v-if="iconAfter">
                    <Icon :name="icon" :size="12" :class="{ 'rotate-180': isOpen }" />
                </template>
            </BaseButton>
        </template>
    </div>
</template>

<style>
.folded-to-lines {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: var(--shown-lines);
    line-clamp: var(--shown-lines);
}

/* Folded, only the first paragraph shows, without a heading above it. */
.folded-to-lines .rich-text > p:first-of-type ~ *,
.folded-to-lines .rich-text > :is(h1, h2, h3, h4):first-child:not(:only-child) {
    display: none;
}
</style>
