<script setup lang="ts">
import RecordMenu from "@/components/library/RecordMenu.vue";
import type { LayoutMenu } from "@/generated/types/core";

// A record's actions menu in a declared layout, such as a publication's header: the kit's menu with its actions
// button, bound to the record the server built it for.
defineProps<{ node: LayoutMenu }>();
</script>

<template>
  <template v-if="node.menu !== undefined">
    <RecordMenu :menu="node.menu" />
  </template>
</template>
