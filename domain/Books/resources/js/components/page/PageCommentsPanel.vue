<script setup lang="ts">
import PageComponent from "@components/layout/PageComponent.vue";
import type { ReaderTextPartData } from "@generated/types/core";
import PagePanel from "./PagePanel.vue";

/**
 * The comments on a page of a book, on its words and on the whole, beside the page.
 */

// ----------[ Setup ]----------

defineProps<{
    part: ReaderTextPartData;
    closeHref: string;
}>();
</script>

<template>
    <PagePanel icon="speech" :title="part.title" :close-href="closeHref">
        <PageComponent :named="part.listComponent" :part="part" class="-mx-2" />
    </PagePanel>
</template>
