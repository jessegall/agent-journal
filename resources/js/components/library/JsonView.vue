<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";
import { computed, ref } from "vue";
import MaskedMark from "./MaskedMark.vue";
import { jsonLines, textOfLines } from "./jsonLines";
import type { JsonPiece } from "./jsonLines";

/**
 * A JSON text under its heading with Copy: highlighted in a box that stops at 220 px and scrolls inside itself, its long
 * lines wrapped so a narrow panel never scrolls sideways. A string that is the masked mark the journal stored in place
 * of a secret shows as the masked mark; Copy keeps the mark.
 */
const props = defineProps<{ heading: string; text: string; maskedMark?: string }>();

const PIECE_COLOURS: Record<JsonPiece["type"], string> = {
    key: "text-sx-key",
    string: "text-sx-str",
    number: "text-sx-num",
    literal: "text-sx-lit",
    punctuation: "text-sx-punct",
    plain: "",
};

const lines = computed(() => jsonLines(props.text));

function isMasked(piece: JsonPiece): boolean {
    return props.maskedMark !== undefined && piece.type === "string" && piece.text === `"${props.maskedMark}"`;
}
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
                data-json-copy
                @click="copy"
            >
                <Icon name="copy" :size="13" />
                {{ copyWord }}
            </Button>
        </div>
        <div
            class="max-h-[220px] overflow-auto rounded-field border border-line bg-code-bg px-2.5 py-2 font-mono text-badge leading-[1.55] wrap-anywhere whitespace-pre-wrap text-text"
            :data-json-view="heading.toLowerCase()"
        >
            <template v-for="(line, number) in lines" :key="number">
                <div>
                    <template v-for="(piece, place) in line" :key="place">
                        <template v-if="isMasked(piece)"><MaskedMark /></template>
                        <template v-else
                            ><span :class="PIECE_COLOURS[piece.type]" :data-json-piece="piece.type">{{ piece.text }}</span></template
                        >
                    </template>
                </div>
            </template>
        </div>
    </section>
</template>
