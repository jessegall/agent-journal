<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import type { ReaderOutlineData } from "@/generated/types/core";

/**
 * The headings of a text under a title, indented by level, each a link to its place in the text.
 */

// ----------[ Setup ]----------

defineProps<{
    outline: ReaderOutlineData;
}>();

const INDENTS = ["pl-0", "pl-3", "pl-6", "pl-9"];
</script>

<template>
    <TitledSection :title="outline.title" :level="3" compact is-inset data-text-outline>
        <ol class="flex flex-col gap-1 px-6 text-body">
            <template v-for="entry in outline.entries" :key="entry.anchor">
                <li :class="INDENTS[Math.min(entry.level, INDENTS.length) - 1]">
                    <a class="text-text-2 hover:text-text hover:underline" :href="`#${entry.anchor}`">
                        {{ entry.text }}
                    </a>
                </li>
            </template>
        </ol>
    </TitledSection>
</template>
