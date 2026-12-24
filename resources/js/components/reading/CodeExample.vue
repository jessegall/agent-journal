<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import CodeFrame from "@components/reading/CodeFrame.vue";
import CodeTab from "@components/reading/CodeTab.vue";
import { useCodeColoring, useCodeScheme } from "@shared/useCodeColors";
import { chooseStored, useStoredChoice } from "@shared/useStoredChoice";
import type { ReadingCodeData } from "@/generated/types/core";

/**
 * A code example in the language the reader chose, which every example with that language then shows, or in its first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    codes: ReadingCodeData[];
}>();

const LANGUAGE_CHOICE = "reading-language";

const element = useTemplateRef<HTMLElement>("element");

// ----------[ Composables ]----------

const language = useStoredChoice(
    LANGUAGE_CHOICE,
    props.codes.map(({ label }) => label),
);

useCodeScheme(() => element.value);
useCodeColoring(
    () => element.value,
    () => chosenCode().code,
);

// ----------[ Computed ]----------

const shown = computed(chosenCode);
const hasLanguages = computed(() => props.codes.length > 1);

// ----------[ Methods ]----------

function chosenCode(): ReadingCodeData {
    return props.codes.find(({ label }) => label === language.value) ?? props.codes[0];
}
</script>

<template>
    <div ref="element">
        <CodeFrame :label="hasLanguages ? undefined : shown.label" :text="shown.code">
            <template v-if="hasLanguages" #tabs>
                <template v-for="code in codes" :key="code.label">
                    <CodeTab
                        :label="code.label"
                        :is-chosen="code.label === shown.label"
                        @choose="chooseStored(LANGUAGE_CHOICE, code.label)"
                    />
                </template>
            </template>
            <pre
                :key="shown.label"
                class="m-0 overflow-x-auto border-0 bg-transparent font-mono text-body leading-[22px] text-inherit"
                tabindex="0"
            ><code :class="shown.language ? `language-${shown.language}` : undefined" v-text="shown.code" /></pre>
        </CodeFrame>
    </div>
</template>
