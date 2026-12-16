<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import TitledSection from "@components/display/TitledSection.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { ScrollListData } from "@/generated/types/core";

/**
 * A titled list of reader lines that the page sends one page at a time; scrolling to its end reads the next page.
 */

// ----------[ Setup ]----------

defineProps<{
    prop: string;
    list: ScrollListData;
}>();
</script>

<template>
    <TitledSection :title="list.title" :level="3" compact is-inset>
        <InfiniteScroll :data="prop" only-next preserve-url>
            <ReaderLines :lines="list.items" is-inset />
        </InfiniteScroll>
    </TitledSection>
</template>
