<script setup lang="ts">
/**
 * A titled list of reader lines that the page sends one page at a time; scrolling to its end reads the next page.
 */
import { InfiniteScroll } from "@inertiajs/vue3";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { ScrolledLinesData } from "@/generated/types/core";

defineProps<{ prop: string; list: ScrolledLinesData }>();
</script>

<template>
    <TitledSection :title="list.title" :level="3" compact>
        <InfiniteScroll :data="prop" only-next preserve-url>
            <ReaderLines :lines="list.items" />
        </InfiniteScroll>
    </TitledSection>
</template>
