<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import { translate } from "@shared/translate";
import type { ChatEntryData } from "@generated/types/chat";
import { useFoldedText } from "../../composables/useFoldedText";

/**
 * What the two wrote, folded to its first lines, with a button that opens all of it in the box itself.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: ChatEntryData;
}>();

const FOLDED = "subagent-text-folded";

// ----------[ State ]----------

const isOpen = ref(false);
const text = useTemplateRef<HTMLElement>("text");

// ----------[ Composables ]----------

const { lines, isLong } = useFoldedText(text, () => props.entry.html, FOLDED);
</script>

<template>
    <div>
        <div
            ref="text"
            class="mt-1 text-field leading-[1.55] [overflow-wrap:anywhere]"
            :class="[{ [FOLDED]: !isOpen }, `subagent-text-${entry.subagentMessage!.type}`]"
            data-subagent-text
        >
            <template v-if="entry.textBlocks.length > 0"><TextBlocks :blocks="entry.textBlocks" /></template>
            <template v-else><RichText :html="entry.html" /></template>
        </div>
        <button
            v-if="isLong"
            type="button"
            class="relative mt-0.5 -ml-1 flex h-6 items-center gap-1 rounded-control px-1 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
            :aria-expanded="isOpen"
            data-subagent-more
            @click="isOpen = !isOpen"
        >
            <Icon name="chevron-down" :size="12" :class="{ 'rotate-180': isOpen }" />
            {{
                isOpen
                    ? translate("chat.frontend.list.subagent.less")
                    : translate("chat.frontend.list.subagent.more", { count: lines })
            }}
        </button>
    </div>
</template>

<style>
.subagent-text-folded {
    --lines: 2;

    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: var(--lines);
    line-clamp: var(--lines);
}

/* Folded, only the first paragraph shows, without a heading above it. */
.subagent-text-folded .rich-text > p:first-of-type ~ *,
.subagent-text-folded .rich-text > :is(h1, h2, h3, h4):first-child:not(:only-child) {
    display: none;
}

.subagent-text-folded.subagent-text-report {
    --lines: 4;
}

.subagent-text-folded.subagent-text-message {
    --lines: 6;
}
</style>
