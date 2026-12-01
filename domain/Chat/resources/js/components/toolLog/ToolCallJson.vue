<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";
import { computed, ref } from "vue";
import { jsonLines, textOfLines } from "../../jsonLines";
import type { JsonPiece } from "../../jsonLines";

/**
 * What a tool call sent or got back, under its heading with Copy: highlighted JSON in a box that stops at 220 px and
 * scrolls inside itself, its long lines wrapped so the narrow panel never scrolls sideways.
 */
const props = defineProps<{ heading: string; text: string }>();

const PIECE_COLOURS: Record<JsonPiece["type"], string> = {
    key: "text-sx-key",
    string: "text-sx-str",
    number: "text-sx-num",
    literal: "text-sx-lit",
    punctuation: "text-sx-punct",
    plain: "",
};

const lines = computed(() => jsonLines(props.text));
const copyWord = ref("Copy");

function copy(): void {
    navigator.clipboard.writeText(textOfLines(lines.value)).then(
        () => (copyWord.value = "Copied"),
        () => (copyWord.value = "Not copied"),
    );
}
</script>

<template>
    <section>
        <div class="mb-1 flex items-center justify-between">
            <h3 class="text-badge font-medium text-text-3">{{ heading }}</h3>
            <Button
                variant="bare"
                type="button"
                class="inline-flex h-5 items-center gap-1 rounded-control px-1.25 text-badge text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                :aria-label="`Copy the ${heading.toLowerCase()}`"
                data-tool-call-copy
                @click="copy"
            >
                <Icon name="copy" :size="13" />
                {{ copyWord }}
            </Button>
        </div>
        <div
            class="max-h-[220px] overflow-auto rounded-field border border-line bg-code-bg px-2.5 py-2 font-mono text-badge leading-[1.55] wrap-anywhere whitespace-pre-wrap text-text"
            :data-tool-call-json="heading.toLowerCase()"
        >
            <template v-for="(line, number) in lines" :key="number">
                <div>
                    <template v-for="(piece, place) in line" :key="place">
                        <span :class="PIECE_COLOURS[piece.type]" :data-json-piece="piece.type">{{ piece.text }}</span>
                    </template>
                </div>
            </template>
        </div>
    </section>
</template>
