<script setup lang="ts">
import { computed } from "vue";
import CodeExample from "@components/reading/CodeExample.vue";
import FlowDiagram from "@components/reading/FlowDiagram.vue";
import { diagramIn } from "@components/reading/flowDiagram";
import ReadingFold from "@components/reading/ReadingFold.vue";
import Icon from "@components/icon/Icon.vue";
import type { ReadingBlockData } from "@/generated/types/core";

/**
 * One block of the text that is read: its words, a note that stands apart, a part that folds, a code example or a diagram.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: ReadingBlockData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

/** The diagram of a block that holds one code; none for any other code, which stays a code. */
const diagram = computed(() => {
    const [code, ...others] = props.block.codes;

    return code === undefined || others.length > 0 ? null : diagramIn(code.language, code.code);
});
</script>

<template>
    <template v-if="diagram">
        <FlowDiagram
            v-bind="$attrs"
            :diagram="diagram"
            class="reading-code mt-12! first:mt-0! max-[760px]:first:mt-1!"
        />
    </template>
    <template v-else-if="block.codes.length > 0">
        <CodeExample v-bind="$attrs" :codes="block.codes" class="reading-code" />
    </template>
    <template v-if="block.fold">
        <ReadingFold v-bind="$attrs" :fold="block.fold" class="reading-code" />
    </template>
    <template v-if="block.note">
        <aside
            v-bind="$attrs"
            class="reading-code flex items-start gap-3 rounded-card border border-border-2 px-4.5 py-4 text-text"
            data-reading-note
        >
            <Icon name="info" :size="15" class="mt-1.25 flex-none text-text-3" />
            <div class="reading-note min-w-0 flex-1" v-html="block.note" />
        </aside>
    </template>
    <template v-if="block.html">
        <div v-bind="$attrs" v-html="block.html" />
    </template>
</template>
