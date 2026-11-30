<script setup lang="ts">
import { computed } from "vue";
import Chip from "@/components/library/Chip.vue";
import DriverMark from "@/components/library/DriverMark.vue";
import ServiceMark from "@/components/library/ServiceMark.vue";
import Icon from "@/components/library/Icon.vue";
import type { IconName } from "@/components/library/Icon.vue";
import StateBadge from "@/components/library/StateBadge.vue";
import SwitchCase from "@/components/library/SwitchCase.vue";
import type { LayoutText } from "@/generated/types/core";
import { dateTime, dateTimeWithZone } from "@/library/format";

// A line of text of a declared layout, drawn by its style.
const props = defineProps<{ node: LayoutText }>();

// The server gives every badge its tone.
const badgeTone = computed(() => props.node.tone ?? "quiet");
</script>

<template>
  <SwitchCase :value="node.style">
    <template #heading>
      <h2 class="font-semibold text-card text-text">
        {{ node.text }}
      </h2>
    </template>
    <template #badge>
      <StateBadge :label="node.text ?? ''" :tone="badgeTone" />
    </template>
    <template #icon>
      <Icon
        :name="(node.text ?? 'info') as IconName"
        :size="14"
        class="text-text-3"
      />
    </template>
    <template #driver>
      <DriverMark :driver="node.text ?? ''" />
    </template>
    <template #service>
      <ServiceMark :provider="node.text ?? ''" :label="node.text ?? ''" />
    </template>
    <template #service-large>
      <ServiceMark :provider="node.text ?? ''" :label="node.text ?? ''" :size="36" />
    </template>
    <template #bullet>
      <li
        class="relative pl-4 leading-normal text-text-2 before:absolute before:top-[0.62em] before:left-[3px] before:size-1 before:rounded-full before:bg-text-4 before:content-['']"
      >
        {{ node.text }}
      </li>
    </template>
    <template #chip>
      <Chip>{{ node.text }}</Chip>
    </template>
    <template #paragraph>
      <p class="text-body whitespace-pre-wrap text-text">
        {{ node.text }}
      </p>
    </template>
    <template #code>
      <code class="font-mono text-field [overflow-wrap:anywhere]">{{
        node.text
      }}</code>
    </template>
    <template #time>
      <span data-layout-text="time" class="text-text-3"
        >{{ node.text }}
        <time :datetime="node.detail ?? ''">{{
          dateTime(node.detail ?? "")
        }}</time></span
      >
    </template>
    <template #zoned-time>
      <span data-layout-text="zoned-time" class="text-text-3"
        >{{ node.text }}
        <time :datetime="node.detail ?? ''">{{
          dateTimeWithZone(node.detail ?? "")
        }}</time></span
      >
    </template>
    <template #spoken>
      <span data-layout-text="spoken" class="sr-only">{{ node.text }}</span>
    </template>
    <template #muted>
      <span data-layout-text="muted" class="text-text-3">{{ node.text }}</span>
    </template>
    <template #default>
      <span :data-layout-text="node.style" class="text-text">{{
        node.text
      }}</span>
    </template>
  </SwitchCase>
</template>
