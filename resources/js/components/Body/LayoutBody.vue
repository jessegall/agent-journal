<script setup lang="ts">
import type { LayoutBody } from "@/generated/types/core";

// A trusted rich body of a declared layout: HTML the journal's safe Markdown renderer made on the server, the one
// part a layout shows as markup.
defineProps<{ node: LayoutBody }>();
</script>

<template>
  <div class="prose" v-html="node.body?.html" />
</template>
