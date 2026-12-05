<script setup lang="ts">
import type { RecordShareSectionData } from "@generated/types/documents";
import ShareButton from "@components/sharing/ShareButton.vue";

/**
 * A record's share control as a native part of its layout.
 */
defineProps<RecordShareSectionData>();
</script>

<template>
    <ShareButton :reference="reference" />
</template>
