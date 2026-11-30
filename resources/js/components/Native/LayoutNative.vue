<script setup lang="ts">
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import type { LayoutPartData } from "@/generated/types/core";

defineProps<{ part: LayoutPartData }>();
</script>

<template>
  <ComponentView v-if="part.native" :node="part.native" />
</template>
