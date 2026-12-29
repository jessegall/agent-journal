<script setup lang="ts">
import FoldableText from "@components/text/FoldableText.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import { translate } from "@shared/translate";
import type { WorkMessageEntryData } from "@generated/types/chat";

/**
 * What agents wrote each other, folded to its first lines, with a button that opens all of it in the card itself.
 */

// ----------[ Setup ]----------

defineProps<{
    entry: Pick<WorkMessageEntryData, "html" | "textBlocks">;
    shownLines?: number;
}>();
</script>

<template>
    <FoldableText
        :text="entry.html"
        look="compact"
        :shown-lines="shownLines"
        :content-attributes="{ 'data-started-agent-text': '' }"
        :button-attributes="{ 'data-started-agent-more': '' }"
    >
        <template v-if="entry.textBlocks.length > 0"><TextBlocks :blocks="entry.textBlocks" /></template>
        <template v-else><RichText :html="entry.html" /></template>
        <template #label="{ open, lines }">
            {{
                open
                    ? translate("chat.frontend.list.started_agent.less")
                    : translate("chat.frontend.list.started_agent.more", { count: lines })
            }}
        </template>
    </FoldableText>
</template>
