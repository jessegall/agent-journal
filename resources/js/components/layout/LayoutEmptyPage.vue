<script setup lang="ts">
import { computed } from "vue";
import Icon, { type IconName } from "@/components/library/Icon.vue";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { detailOf, textOf } from "@/components/ComponentView/componentNode";
import type { ComponentNode } from "@/generated/types/component-nodes";
import type { LayoutBox } from "@/generated/types/core";

// A page that holds nothing yet: its subject's icon on a tile, the title, one sentence and the action that makes the
// first one, centred in all of the page under its header.
const props = defineProps<{ part: LayoutBox }>();
const firstSlots = new Set(["icon", "empty"]);
const firstActions = computed(() =>
  props.part.children.filter((child) => !firstSlots.has(child.key)),
);

function partNamed(key: string): ComponentNode | undefined {
  return props.part.children.find((child) => child.key === key);
}
</script>

<template>
  <div
    data-layout-box="page-empty"
    role="region"
    :aria-label="textOf(partNamed('empty')) ?? ''"
    class="flex min-h-0 flex-1 items-center justify-center overflow-auto p-6"
  >
    <div
      class="flex max-w-[360px] flex-col items-center text-center text-empty text-text-3"
    >
      <span
        class="mb-3.5 flex size-10 items-center justify-center rounded-card border border-line bg-bg-2 text-text-4"
      >
        <Icon
          :name="(textOf(partNamed('icon')) ?? 'info') as IconName"
          :size="20"
        />
      </span>
      <p class="mb-1 font-medium text-text-2">{{ textOf(partNamed("empty")) }}</p>
      <p>{{ detailOf(partNamed("empty")) }}</p>
      <template v-if="firstActions.length > 0">
        <div class="mt-4 flex items-center gap-2">
          <template v-for="child in firstActions" :key="child.key">
            <ComponentView :node="child" />
          </template>
        </div>
      </template>
    </div>
  </div>
</template>
