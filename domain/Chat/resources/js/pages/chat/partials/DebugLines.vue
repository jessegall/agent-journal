<script setup lang="ts">
import Icon from "@library/Icon";
import { ref } from "vue";
import type { ChatRun } from "../../../chatRuns";
import AgentLogLines from "./AgentLogLines.vue";
import WorkingLabel from "./WorkingLabel.vue";

defineProps<{ run: ChatRun }>();

const emit = defineEmits<{ open: [lineId: string] }>();
const isUnfolded = ref(false);
</script>

<template>
  <div class="group flex flex-col items-start gap-0.5" data-debug-lines>
    <button
      type="button"
      class="inline-flex items-center gap-1.5 rounded-control text-[10.5px] hover:text-text-3"
      :class="run.state === 'failed' ? 'text-danger' : 'text-text-4'"
      :aria-expanded="isUnfolded"
      data-debug-toggle
      @click="isUnfolded = !isUnfolded"
    >
      <WorkingLabel :active="run.state === 'active'">{{ run.label }}</WorkingLabel>
      <Icon name="caret" :size="10" :class="{ 'rotate-180': isUnfolded }" />
    </button>
    <AgentLogLines
      v-if="isUnfolded"
      class="pl-4"
      :lines="run.lines"
      :failed="run.state === 'failed'"
      @open="emit('open', $event)"
    />
  </div>
</template>
