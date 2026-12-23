<script setup lang="ts">
import { computed } from "vue";
import WrittenText from "./WrittenText.vue";
import { writtenBlocksOf } from "../../writtenBlocks";

/**
 * The words of a message as its writer typed them, with the lines they quote as a quote.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
}>();

// ----------[ Computed ]----------

const blocks = computed(() => writtenBlocksOf(props.text));
</script>

<template>
    <div class="flex flex-col gap-2 text-body whitespace-pre-wrap text-text [overflow-wrap:anywhere]">
        <template v-for="(block, index) in blocks" :key="index">
            <template v-if="block.isQuote">
                <blockquote class="border-l-2 border-border-3 pl-3 text-text-2" data-written-quote>
                    <WrittenText :text="block.text" />
                </blockquote>
            </template>
            <template v-else>
                <p><WrittenText :text="block.text" /></p>
            </template>
        </template>
    </div>
</template>
