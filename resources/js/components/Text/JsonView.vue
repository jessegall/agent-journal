<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import { computed } from "vue";
import MaskedMark from "@components/Text/MaskedMark.vue";
import { jsonLines, textOfLines } from "@components/display/jsonLines";
import type { JsonPiece } from "@components/display/jsonLines";

/**
 * A JSON text under its heading with Copy: highlighted in a box that stops at 220 px and scrolls inside itself, its long
 * lines wrapped so a narrow panel never scrolls sideways. A string that is the masked mark the journal stored in place
 * of a secret shows as the masked mark; Copy keeps the mark.
 */
const props = defineProps<{ heading: string; text: string | null; maskedMark?: string }>();

const PIECE_COLOURS: Record<JsonPiece["type"], string> = {
    key: "text-sx-key",
    string: "text-sx-str",
    number: "text-sx-num",
    literal: "text-sx-lit",
    punctuation: "text-sx-punct",
    plain: "",
};

const lines = computed(() => (props.text === null ? [] : jsonLines(props.text)));
const WIDTHS = ["25%", "56%", "74%", "12%"];

function isMasked(piece: JsonPiece): boolean {
    return props.maskedMark !== undefined && piece.type === "string" && piece.text === `"${props.maskedMark}"`;
}
</script>

<template>
    <section :aria-busy="text === null">
        <div class="mb-1 flex items-center justify-between">
            <h3 class="text-badge font-medium text-text-3">{{ heading }}</h3>
            <SkeletonBar v-if="text === null" height="icon" />
            <CopyButton v-else :text="textOfLines(lines)" :label="`Copy the ${heading.toLowerCase()}`" data-json-copy />
        </div>
        <div
            class="max-h-[220px] overflow-auto rounded-field border border-line bg-code-bg px-2.5 py-2 font-mono text-badge leading-[1.55] wrap-anywhere whitespace-pre-wrap text-text"
            :data-json-view="heading.toLowerCase()"
        >
            <SkeletonLines v-if="text === null" bare height="argument" :count="WIDTHS.length" :widths="WIDTHS" />
            <template v-else>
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
            </template>
        </div>
    </section>
</template>
