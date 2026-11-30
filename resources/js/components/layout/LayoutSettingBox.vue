<script setup lang="ts">
import { computed } from "vue";
import SettingRow from "@/components/library/SettingRow.vue";
import ComponentView from "@/components/ComponentView/ComponentView.vue";
import { textOf } from "@/components/ComponentView/componentNode";
import type { ComponentNode } from "@/generated/types/component-nodes";
import type { LayoutBox } from "@/generated/types/core";

// One setting of a declared layout in the kit's SettingRow: its title and hint are its first parts, its control the
// rest, below the title in a block row and stacked below it on a phone, with long values breaking within their block.
const props = defineProps<{ part: LayoutBox }>();
const isBlock = computed(() => props.part.style === "setting-block");
const rowSlots = new Set(["title", "hint"]);
const rowControl = computed(() =>
  props.part.children.filter((child) => !rowSlots.has(child.key)),
);

function partNamed(key: string): ComponentNode | undefined {
  return props.part.children.find((child) => child.key === key);
}
</script>

<template>
  <SettingRow
    :block="isBlock"
    :title="textOf(partNamed('title')) ?? ''"
    :hint="textOf(partNamed('hint')) ?? undefined"
    :class="
      isBlock ? undefined : 'max-[760px]:flex-col max-[760px]:items-stretch'
    "
  >
    <span
      class="flex flex-wrap items-center gap-2 [overflow-wrap:anywhere]"
      :class="
        isBlock
          ? undefined
          : 'justify-end max-[760px]:justify-start [&_[data-field-label]]:sr-only'
      "
    >
      <template v-for="child in rowControl" :key="child.key">
        <ComponentView :node="child" />
      </template>
    </span>
  </SettingRow>
</template>
