<script setup lang="ts">
import CodeExample from "@components/reading/CodeExample.vue";
import FoldedSection from "@components/reading/FoldedSection.vue";
import Icon from "@components/icon/Icon.vue";
import type { ReadingBlockData } from "@/generated/types/core";

/**
 * One block of the text that is read: its words, a note that stands apart, a part that folds, or a code example.
 */

// ----------[ Setup ]----------

defineProps<{
    block: ReadingBlockData;
}>();
</script>

<template>
    <template v-if="block.codes.length > 0">
        <CodeExample :codes="block.codes" class="reading-code" />
    </template>
    <template v-if="block.fold">
        <FoldedSection :fold="block.fold" class="reading-code" />
    </template>
    <template v-if="block.note">
        <aside
            class="reading-code flex items-start gap-3 rounded-card border border-border-2 px-4.5 py-4 text-text"
            data-reading-note
        >
            <Icon name="info" :size="15" class="mt-1.25 flex-none text-text-3" />
            <div class="reading-note min-w-0 flex-1" v-html="block.note" />
        </aside>
    </template>
    <template v-if="block.html">
        <div v-html="block.html" />
    </template>
</template>
