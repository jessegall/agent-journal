<script setup lang="ts">
import CodeBlock from "@components/Text/CodeBlock.vue";
import Stack from "@components/layout/Stack.vue";
import { computed } from "vue";
import type { TextCommentLocation } from "@generated/types/comments";
import HintText from "@components/Text/HintText.vue";

/**
 * The source lines a text comment points at, from the version it was left on, numbered as in the whole text, with
 * the exact bytes of the quote marked.
 */
const props = defineProps<{ location: TextCommentLocation }>();

type LineExcerpt = { text: string; marked: boolean };

/** One source line by its number in the whole text, split into marked and plain pieces. */
type SourceLine = { number: number; pieces: LineExcerpt[] };

const encoder = new TextEncoder();
const decoder = new TextDecoder();

/**
 * Each line of the part split into marked and plain pieces by the anchor's byte range, counted from the anchor's
 * first line.
 */
const lines = computed<SourceLine[]>(() => {
    const anchor = props.location.anchor;
    const startOffset = anchor.startOffset;
    const endOffset = anchor.endOffset;
    let windowByte = 0;

    return props.location.piece.text.split("\n").map((line, index): SourceLine => {
        const number = props.location.piece.firstLine + index;
        const lineBytes = encoder.encode(line);
        const inWindow = number >= anchor.firstLine && number <= anchor.lastLine;

        if (!inWindow) {
            return { number, pieces: [{ text: line, marked: false }] };
        }

        const lineStart = windowByte;
        windowByte += lineBytes.length + 1;

        if (startOffset === null || endOffset === null) {
            return { number, pieces: [{ text: line, marked: true }] };
        }

        const from = Math.min(Math.max(startOffset - lineStart, 0), lineBytes.length);
        const to = Math.min(Math.max(endOffset - lineStart, 0), lineBytes.length);

        return {
            number,
            pieces: [
                { text: decoder.decode(lineBytes.slice(0, from)), marked: false },
                { text: decoder.decode(lineBytes.slice(from, to)), marked: true },
                { text: decoder.decode(lineBytes.slice(to)), marked: false },
            ],
        };
    });
});
</script>

<template>
    <Stack as="section">
        <HintText>
            Version {{ location.anchor.versionLabel }}, lines {{ location.anchor.firstLine }}–{{
                location.anchor.lastLine
            }}
        </HintText>
        <CodeBlock
           ><template v-for="line in lines" :key="line.number"><span class="text-text-3 tabular-nums">{{ String(line.number).padStart(4, ' ') }}  </span><template v-for="(piece, at) in line.pieces" :key="at"><template v-if="piece.marked"><mark>{{ piece.text }}</mark></template><template v-else>{{ piece.text }}</template></template>
</template></CodeBlock>
    </Stack>
</template>
