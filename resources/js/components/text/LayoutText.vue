<script setup lang="ts">
import { computed } from "vue";
import Chip from "@/components/library/Chip.vue";
import DriverMark from "@/components/library/DriverMark.vue";
import ServiceMark from "@/components/library/ServiceMark.vue";
import Icon from "@/components/library/Icon.vue";
import type { IconName } from "@/components/library/Icon.vue";
import StateBadge from "@/components/library/StateBadge.vue";
import SwitchCase from "@/components/library/SwitchCase.vue";
import type { LayoutPartData } from "@/generated/types/core";
import { dateTime, dateTimeWithZone } from "@/library/format";

// A line of text of a declared layout, drawn by its style.
const props = defineProps<{ part: LayoutPartData }>();

type BadgeTone = "quiet" | "good" | "warn" | "danger" | "busy" | "waiting";

// The server admits only these tones on a badge, so the word is one of them.
const badgeTone = computed(() => (props.part.tone ?? "quiet") as BadgeTone);
</script>

<template>
  <SwitchCase :value="part.style">
    <template #heading>
      <h2 class="font-semibold text-card text-text">
        {{ part.text }}
      </h2>
    </template>
    <template #badge>
      <StateBadge :label="part.text ?? ''" :tone="badgeTone" />
    </template>
    <template #icon>
      <Icon
        :name="(part.text ?? 'info') as IconName"
        :size="14"
        class="text-text-3"
      />
    </template>
    <template #driver>
      <DriverMark :driver="part.text ?? ''" />
    </template>
    <template #service>
      <ServiceMark :provider="part.text ?? ''" :label="part.text ?? ''" />
    </template>
    <template #service-large>
      <ServiceMark :provider="part.text ?? ''" :label="part.text ?? ''" :size="36" />
    </template>
    <template #bullet>
      <li
        class="relative pl-4 leading-normal text-text-2 before:absolute before:top-[0.62em] before:left-[3px] before:size-1 before:rounded-full before:bg-text-4 before:content-['']"
      >
        {{ part.text }}
      </li>
    </template>
    <template #chip>
      <Chip>{{ part.text }}</Chip>
    </template>
    <template #paragraph>
      <p class="text-body whitespace-pre-wrap text-text">
        {{ part.text }}
      </p>
    </template>
    <template #code>
      <code class="font-mono text-field [overflow-wrap:anywhere]">{{
        part.text
      }}</code>
    </template>
    <template #time>
      <span data-layout-text="time" class="text-text-3"
        >{{ part.text }}
        <time :datetime="part.detail ?? ''">{{
          dateTime(part.detail ?? "")
        }}</time></span
      >
    </template>
    <template #zoned-time>
      <span data-layout-text="zoned-time" class="text-text-3"
        >{{ part.text }}
        <time :datetime="part.detail ?? ''">{{
          dateTimeWithZone(part.detail ?? "")
        }}</time></span
      >
    </template>
    <template #spoken>
      <span data-layout-text="spoken" class="sr-only">{{ part.text }}</span>
    </template>
    <template #muted>
      <span data-layout-text="muted" class="text-text-3">{{ part.text }}</span>
    </template>
    <template #default>
      <span :data-layout-text="part.style" class="text-text">{{
        part.text
      }}</span>
    </template>
  </SwitchCase>
</template>
