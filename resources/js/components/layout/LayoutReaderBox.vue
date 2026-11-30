<script setup lang="ts">
import { computed } from "vue";
import Reader from "@/components/library/Reader.vue";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { childrenOf, textOf } from "@/components/ComponentView/componentNode";
import type { ComponentNode } from "@/generated/types/component-nodes";
import type { LayoutBox } from "@/generated/types/core";

// A reader box of a declared layout: its mark, title, metadata line, abstract and actions in the kit Reader, and the rest of
// its parts as the body.
const props = defineProps<{ part: LayoutBox }>();
const readerSlots = new Set(["title", "mark", "metadata", "abstract", "actions"]);
const readerBody = computed(() =>
  props.part.children.filter((child) => !readerSlots.has(child.key)),
);

function partNamed(key: string): ComponentNode | undefined {
  return props.part.children.find((child) => child.key === key);
}
</script>

<template>
  <Reader
    :title="textOf(partNamed('title')) ?? ''"
    :abstract="textOf(partNamed('abstract')) ?? undefined"
  >
    <template v-if="partNamed('mark') !== undefined" #leading>
      <template v-for="child in childrenOf(partNamed('mark'))" :key="child.key">
        <ComponentView :node="child" />
      </template>
    </template>
    <template v-if="partNamed('metadata') !== undefined" #meta>
      <template
        v-for="child in childrenOf(partNamed('metadata'))"
        :key="child.key"
      >
        <ComponentView :node="child" />
      </template>
    </template>
    <template #actions>
      <template
        v-for="child in childrenOf(partNamed('actions'))"
        :key="child.key"
      >
        <ComponentView :node="child" />
      </template>
    </template>
    <div class="flex flex-col gap-3 pt-3">
      <template v-for="child in readerBody" :key="child.key">
        <ComponentView :node="child" />
      </template>
    </div>
  </Reader>
</template>
