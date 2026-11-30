<script setup lang="ts">
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import type { ComponentNode } from "@/generated/types/component-nodes";
import type { LayoutPartData } from "@/generated/types/core";

defineProps<{ part: LayoutPartData }>();
</script>

<template>
  <ComponentView :node="part as ComponentNode" />
</template>
