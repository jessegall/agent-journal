<script setup lang="ts">
import { computed } from "vue";
import CodeLines from "@components/code/CodeLines.vue";
import CodeFrame from "@components/reading/CodeFrame.vue";
import CodeTab from "@components/reading/CodeTab.vue";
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

// ----------[ Composables ]----------

const language = useStoredChoice(
    LANGUAGE_CHOICE,
    props.codes.map(({ label }) => label ?? ""),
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
    <div>
        <CodeFrame :label="hasLanguages ? undefined : (shown.label ?? undefined)" :text="shown.code">
            <template v-if="hasLanguages" #tabs>
                <template v-for="code in codes" :key="code.label ?? ''">
                    <CodeTab
                        :label="code.label ?? ''"
                        :is-chosen="code.label === shown.label"
                        @choose="chooseStored(LANGUAGE_CHOICE, code.label ?? '')"
                    />
                </template>
            </template>
            <CodeLines
                :key="shown.label ?? ''"
                class="px-3.5 py-2 text-body leading-[22px] max-[760px]:px-4"
                tabindex="0"
                :code="shown.code"
                :language="shown.language"
            />
        </CodeFrame>
    </div>
</template>
