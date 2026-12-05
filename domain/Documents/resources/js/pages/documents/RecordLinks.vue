<script setup lang="ts">
import type { RecordLinksSectionData } from "@generated/types/documents";
import LinksPanel from "./partials/LinksPanel.vue";

/**
 * A record's links as a native part of its layout: the links panel with its form to add one.
 */
defineProps<RecordLinksSectionData>();
</script>

<template>
    <LinksPanel :source="source" :links="links" />
</template>
