<script setup lang="ts">
import NativeDisclosure from "@components/layout/NativeDisclosure.vue";
import type { SegmentOutputData } from "@generated/types/processes";

/**
 * The tail of one stream of a segment, as escaped text: control bytes and invalid text arrive as escapes, so nothing in
 * the output can act as markup or a terminal instruction here.
 */
defineProps<{ output: SegmentOutputData }>();
</script>

<template>
    <NativeDisclosure>
        <template #summary>{{ output.stream }}: bytes {{ output.startsAt }} to {{ output.size }} of {{ output.size }}</template>
        <pre tabindex="0">{{ output.text }}</pre>
    </NativeDisclosure>
</template>
