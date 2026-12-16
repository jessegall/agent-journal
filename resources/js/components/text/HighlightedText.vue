<script setup lang="ts">
import { computed } from "vue";

/**
 * A text with every place that holds the words searched for marked, case ignored; the text alone while no words are
 * given.
 */

// ----------[ Types ]----------

interface TextSegment {
    text: string;
    isHit: boolean;
}

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
    words?: string;
}>();

// ----------[ Computed ]----------

const segments = computed(() => segmentsOf(props.text, (props.words ?? "").trim().toLowerCase()));

// ----------[ Methods ]----------

function segmentsOf(text: string, words: string): TextSegment[] {
    if (words === "") {
        return [{ text, isHit: false }];
    }

    const lower = text.toLowerCase();
    const found: TextSegment[] = [];
    let from = 0;
    let at = lower.indexOf(words);

    while (at !== -1) {
        found.push({ text: text.slice(from, at), isHit: false });
        found.push({ text: text.slice(at, at + words.length), isHit: true });
        from = at + words.length;
        at = lower.indexOf(words, from);
    }

    found.push({ text: text.slice(from), isHit: false });

    return found.filter(hasText);
}

function hasText(segment: TextSegment): boolean {
    return segment.text !== "";
}
</script>

<template>
    <template v-for="(segment, index) in segments" :key="index">
        <template v-if="segment.isHit">
            <mark
                class="rounded-[3px] bg-tone-warn/24 text-text shadow-[0_0_0_1px] shadow-tone-warn/24"
                data-highlight
                v-text="segment.text"
            />
        </template>
        <template v-else>{{ segment.text }}</template>
    </template>
</template>
