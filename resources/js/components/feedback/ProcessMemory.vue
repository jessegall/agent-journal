<script setup lang="ts">
import Tooltip from "@components/display/Tooltip.vue";
import { useProcessMemory } from "@shared/processProgress";
import type { ProcessMemoryData } from "@/generated/types/core";

/**
 * The memory of a process in grey, read again while it runs: the most it held, or what it needs while it waits. On hover
 * it says where the number comes from. Nothing stands there when nobody knows.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    memory: ProcessMemoryData | null;
    runningId: string | null;
    side?: "above" | "right";
}>();

// ----------[ Composables ]----------

const memory = useProcessMemory(
    () => props.runningId,
    () => props.memory,
);
</script>

<template>
    <template v-if="memory">
        <Tooltip :text="memory.source" :side="side">
            <span class="text-text-3 tabular-nums" data-process-memory>{{ memory.words }}</span>
        </Tooltip>
    </template>
</template>
