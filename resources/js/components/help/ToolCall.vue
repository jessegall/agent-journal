<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import { callLines, callText } from "@components/help/toolCall";
import CodeFrame from "@components/reading/CodeFrame.vue";
import CodeTab from "@components/reading/CodeTab.vue";
import { useToolShapes } from "@/composables/toolShapes";
import { translate } from "@shared/translate";
import { useCodeScheme } from "@shared/useCodeColors";
import { useStoredChoice } from "@shared/useStoredChoice";
import type { ToolFieldData } from "@/generated/types/core";

/**
 * An example call of a tool, with the fields a call needs or with all of them, in the shapes the reader chose. What only
 * says what to fill in is grey.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    fields: ToolFieldData[];
}>();

const TONES = {
    punctuation: "",
    key: "text-(--script-member,var(--color-tone-commit))",
    value: "text-(--script-string,var(--color-tone-good))",
    literal: "text-(--script-number,var(--color-tone-warn))",
    words: "text-text-3",
};

const element = useTemplateRef<HTMLElement>("element");

// ----------[ Composables ]----------

const shapes = useToolShapes();
const extent = useStoredChoice("tool-call", ["required", "all"]);

useCodeScheme(() => element.value);

// ----------[ Computed ]----------

const lines = computed(() => callLines(props.fields, { isWhole: extent.value === "all", shapes: shapes.value }));
</script>

<template>
    <div ref="element" data-tool-call>
        <CodeFrame :label="translate('core.frontend.help.call')" :text="callText(lines)">
            <template #tabs>
                <CodeTab
                    :label="translate('core.frontend.help.required')"
                    :is-chosen="extent === 'required'"
                    @choose="extent = 'required'"
                />
                <CodeTab
                    :label="translate('core.frontend.help.all')"
                    :is-chosen="extent === 'all'"
                    @choose="extent = 'all'"
                />
            </template>
            <div class="py-0.5 font-mono text-small leading-5" tabindex="0">
                <template v-for="(line, at) in lines" :key="at">
                    <div class="call-line" :style="{ '--depth': line.depth }">
                        <template v-for="(piece, position) in line.pieces" :key="position">
                            <span :class="TONES[piece.tone]">{{ piece.text }}</span>
                        </template>
                    </div>
                </template>
            </div>
        </CodeFrame>
    </div>
</template>
