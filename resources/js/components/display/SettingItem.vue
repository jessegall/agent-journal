<script setup lang="ts">
import { computed } from "vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import { useSearchedWords } from "@/composables/searchedWords";

/**
 * One setting in a SettingGroup: its title with its hint, and its control at the end of the line. A changed setting gets
 * a dot in the line's left margin. One that `stacks` has its control below its title on a narrow page. The words
 * searched for are marked in the title and hint.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    title: string;
    changeLabel?: string;
    hint?: string;
    start?: boolean;
    stacks?: boolean;
}>();

// ----------[ Composables ]----------

const markedWords = useSearchedWords();

// ----------[ Computed ]----------

const look = computed(() => {
    if (props.stacks) return "flex-col gap-2 @2xl/page:flex-row @2xl/page:gap-4";

    return ["gap-4", props.start ? "items-start" : "items-center"];
});
</script>

<template>
    <div
        class="group/setting relative flex min-h-8.5 justify-between border-b border-line px-settings py-2"
        :class="look"
    >
        <template v-if="changeLabel">
            <span class="absolute top-4 left-1.25 size-1.5 @2xl/page:left-5 rounded-full bg-brand" data-setting-changed>
                <span class="sr-only">{{ changeLabel }}</span>
            </span>
        </template>
        <div class="flex min-w-0 flex-col gap-0.75 pt-px">
            <p class="text-field text-text"><HighlightedText :text="title" :words="markedWords" /></p>
            <template v-if="hint">
                <p class="max-w-160 text-small text-text-3"><HighlightedText :text="hint" :words="markedWords" /></p>
            </template>
        </div>
        <div
            class="flex shrink-0 items-center"
            :class="stacks ? '@2xl/page:justify-end @2xl/page:text-right' : 'justify-end text-right'"
        >
            <slot />
        </div>
    </div>
</template>
