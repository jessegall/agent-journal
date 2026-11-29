<script setup lang="ts">
import { computed } from "vue";
import CountedProgress from "@/components/library/CountedProgress.vue";
import Meter from "@/components/library/Meter.vue";
import UsageMeter from "@/components/library/UsageMeter.vue";
import SwitchCase from "@/components/library/SwitchCase.vue";
import type { LayoutPartData } from "@/generated/types/core";

// A measured reading of a declared layout: a counted progress for pieces, otherwise a meter that reads its value aloud
// with the number beside the bar. An allowance in use is the kit's UsageMeter, alone with its readings as a tip in a
// list row, or with its percent in a reader.
const props = defineProps<{ part: LayoutPartData }>();
const progress = computed(() => props.part.progress);
const share = computed(() =>
  progress.value === undefined || progress.value.max === 0
    ? 0
    : Math.round((progress.value.value / progress.value.max) * 100),
);
// The part's own text when it names the count, such as 3 of 5 phases done; else the words built from the numbers.
const words = computed(() =>
  progress.value === undefined
    ? ""
    : (props.part.text ??
      `${progress.value.value} of ${progress.value.max} ${progress.value.unit}`),
);
</script>

<template>
  <template v-if="progress !== undefined">
    <SwitchCase :value="part.style">
      <template #counted>
        <CountedProgress
          :owner="progress.label"
          :finished="progress.value"
          :total="progress.max"
          :text="words"
        />
      </template>
      <template #share>
        <span class="flex items-center gap-2">
          <Meter
            :value="progress.value"
            :max="progress.max"
            :unit="progress.unit"
            :label="progress.label"
          />
          <span class="w-8 text-right text-small text-text-3 tabular-nums"
            >{{ share }}%</span
          >
        </span>
      </template>
      <template #usage-row>
        <UsageMeter
          variant="row"
          :value="progress.value"
          :tip="part.detail ?? ''"
        />
      </template>
      <template #usage>
        <span class="flex w-full items-center gap-2.5">
          <Meter
            fluid
            size="lg"
            :value="progress.value"
            :label="`${progress.value}% used`"
          />
          <span
            class="shrink-0 text-small whitespace-nowrap tabular-nums"
            :class="
              progress.value >= 90 ? 'font-medium text-text' : 'text-text-3'
            "
            >{{ progress.value }}% used</span
          >
        </span>
      </template>
      <template #default>
        <span class="flex items-center gap-2.5">
          <Meter
            fluid
            size="lg"
            :value="progress.value"
            :max="progress.max"
            :unit="progress.unit"
            :label="progress.label"
          />
          <span class="text-small text-text-3 tabular-nums">{{ words }}</span>
        </span>
      </template>
    </SwitchCase>
  </template>
</template>
