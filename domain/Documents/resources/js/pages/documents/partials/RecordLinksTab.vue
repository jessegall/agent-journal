<script setup lang="ts">
import type { RecordLinksPartData } from "@generated/types/documents";
import RecordLinks from "../RecordLinks.vue";

/**
 * A document's or report's Links tab: the records it links to, and the form that adds one.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ links: RecordLinksPartData }>();
</script>

<template>
    <RecordLinks v-bind="links" />
</template>
