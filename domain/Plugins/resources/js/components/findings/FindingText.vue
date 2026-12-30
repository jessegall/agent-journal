<script setup lang="ts">
import CodeLines from "@components/code/CodeLines.vue";

/**
 * A few lines of code in the colours of their file.
 */

// ----------[ Setup ]----------

defineProps<{
    code: string;
    fileName: string;
}>();
</script>

<template>
    <CodeLines class="rounded-control px-2 py-1.5 text-small leading-5" :code="code" :file-name="fileName" />
</template>
