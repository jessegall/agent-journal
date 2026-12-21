<script setup lang="ts">
import FoldableText from "@components/text/FoldableText.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import { translate } from "@shared/translate";
import AnswerRequested from "../display/AnswerRequested.vue";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * What the two wrote, folded to its first lines, with a button that opens all of it in the box itself.
 */

// ----------[ Setup ]----------

defineProps<{
    entry: ChatEntryData;
}>();

const FOLDED = "subagent-text-folded";
</script>

<template>
    <FoldableText
        :text="entry.html"
        :folded-class="FOLDED"
        :content-class="`mt-1 text-small leading-[1.55] [&_.rich-text]:text-small [&_.rich-text]:leading-[1.55] [&_.text-body]:text-small [overflow-wrap:anywhere] subagent-text-${entry.subagentMessage!.type}`"
        button-class="relative mt-0.5 -ml-1 flex h-6 items-center gap-1 rounded-control px-1 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
        :content-attributes="{ 'data-subagent-text': '' }"
        :button-attributes="{ 'data-subagent-more': '' }"
    >
        <template v-if="entry.textBlocks.length > 0"><TextBlocks :blocks="entry.textBlocks" /></template>
        <template v-else><RichText :html="entry.html" /></template>
        <template #label="{ open, lines }">
            {{
                open
                    ? translate("chat.frontend.list.subagent.less")
                    : translate("chat.frontend.list.subagent.more", { count: lines })
            }}
        </template>
    </FoldableText>
    <AnswerRequested v-if="entry.requestsAnswer" />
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
