<script setup lang="ts">
import { computed } from "vue";
import { escapedPattern, wordStartPattern } from "@shared/wordStart";

/**
 * A text with every place that holds the words searched for marked, case ignored; the text alone while no words are
 * given. Words given as a list are marked each by itself, as one text as one phrase. With the place at the start of a word, each of the words is marked by itself, only where a word starts with it.
 * The marks have a filled ground, or in a quiet list only stand out by being bright.
 */

// ----------[ Types ]----------

interface TextSegment {
    text: string;
    isHit: boolean;
}

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        text: string;
        words?: string | readonly string[];
        match?: "anywhere" | "word-start";
        look?: "filled" | "bright";
    }>(),
    {
        words: "",
        match: "anywhere",
        look: "filled",
    },
);

// ----------[ Computed ]----------

const pattern = computed(() => (typeof props.words === "string" ? patternOf(props.words.trim()) : patternOfEach()));

const segments = computed(() => {
    if (pattern.value === null) return [{ text: props.text, isHit: false }];

    return props.text
        .split(pattern.value)
        .map((text, at): TextSegment => ({ text, isHit: at % 2 === 1 }))
        .filter(hasText);
});

// ----------[ Methods ]----------

function patternOf(words: string): RegExp | null {
    if (words === "") return null;

    return props.match === "anywhere" ? new RegExp(`(${escapedPattern(words)})`, "gi") : wordStartPattern(words);
}

function patternOfEach(): RegExp | null {
    const listed = [...props.words].filter((word) => word !== "").sort((one, other) => other.length - one.length);

    return listed.length === 0 ? null : new RegExp(`(${listed.map(escapedPattern).join("|")})`, "gi");
}

function hasText(segment: TextSegment): boolean {
    return segment.text !== "";
}
</script>

<template>
    <template v-for="(segment, index) in segments" :key="index">
        <template v-if="segment.isHit">
            <mark
                class="text-text"
                :class="
                    look === 'filled'
                        ? 'rounded-[3px] bg-tone-warn/24 shadow-[0_0_0_1px] shadow-tone-warn/24'
                        : 'bg-transparent font-semibold'
                "
                data-highlight
                v-text="segment.text"
            />
        </template>
        <template v-else>{{ segment.text }}</template>
    </template>
</template>
