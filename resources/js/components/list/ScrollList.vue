<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import PageScroll from "@components/list/PageScroll.vue";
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
        <PageScroll :data="prop" only-next>
            <ReaderLines :lines="list.items" is-inset />
        </PageScroll>
    </TitledSection>
</template>
