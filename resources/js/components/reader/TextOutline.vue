<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { useCurrentHeading } from "@/composables/useCurrentHeading";
import type { ReaderOutlineData } from "@/generated/types/core";

/**
 * The headings of a text under a title, indented by level, each a link to its place in the text; the one you are at
 * stands out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    outline: ReaderOutlineData;
}>();

const INDENTS = ["pl-0", "pl-3", "pl-6", "pl-9"];

// ----------[ Composables ]----------

const { current, goTo } = useCurrentHeading(() => props.outline);
</script>

<template>
    <TitledSection :title="outline.title" :level="3" compact is-inset data-text-outline>
        <ol class="flex flex-col gap-1 px-6 text-body">
            <template v-for="entry in outline.entries" :key="entry.anchor">
                <li :class="INDENTS[Math.min(entry.level, INDENTS.length) - 1]">
                    <a
                        class="hover:text-text hover:underline"
                        :class="entry.anchor === current ? 'font-medium text-text' : 'text-text-2'"
                        :aria-current="entry.anchor === current ? 'location' : undefined"
                        :href="`#${entry.anchor}`"
                        @click.prevent="goTo(entry.anchor)"
                    >
                        {{ entry.text }}
                    </a>
                </li>
            </template>
        </ol>
    </TitledSection>
</template>
