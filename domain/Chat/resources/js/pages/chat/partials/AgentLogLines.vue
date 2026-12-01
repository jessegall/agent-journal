<script setup lang="ts">
import Button from "@library/Button";
import { onMounted, onUnmounted, ref } from "vue";
import type { AgentLogLineData } from "@generated/types/chat";
import { clockOf } from "../../../agentLogTimes";

defineProps<{ lines: AgentLogLineData[]; failed: boolean }>();

const emit = defineEmits<{ open: [lineId: string] }>();
const now = ref(Date.now());
let ticker: ReturnType<typeof setInterval>;

onMounted(() => {
    ticker = setInterval(() => (now.value = Date.now()), 1000);
});

onUnmounted(() => clearInterval(ticker));

function countdownOf(retryAt: string): string {
    return `in ${Math.max(0, Math.ceil((Date.parse(retryAt) - now.value) / 1000))} s`;
}
</script>

<template>
    <ol class="flex flex-col gap-0.5 text-left" aria-label="Log">
        <li v-for="line in lines" :key="line.id">
            <Button
                variant="bare"
                class="flex max-w-full items-baseline gap-1.5 rounded-control text-left text-meta hover:text-text-3"
                :class="failed && line.isFailure ? 'text-danger' : 'text-text-4'"
                :data-debug-line="line.type"
                :title="`Log: ${line.title}`"
                @click="emit('open', line.id)"
            >
                <span class="shrink-0 font-mono">{{ clockOf(line.at) }}</span>
                <span aria-hidden="true">·</span>
                <span class="shrink-0 font-medium">{{ line.title }}</span>
                <span v-if="line.retryAt !== null" class="min-w-0" data-debug-countdown>
                    · {{ line.detail }} {{ countdownOf(line.retryAt) }}
                </span>
                <span v-else-if="line.detail !== ''" class="min-w-0">· {{ line.detail }}</span>
            </Button>
        </li>
    </ol>
</template>
