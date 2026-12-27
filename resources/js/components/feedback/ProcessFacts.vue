<script setup lang="ts">
import { computed } from "vue";
import ProcessMemory from "@components/feedback/ProcessMemory.vue";
import ProcessState from "@components/feedback/ProcessState.vue";
import type { ProcessItemData } from "@/generated/types/core";

/**
 * The line under the name of a process: how far it is, its memory, and what it is. A phone has no room for the memory in
 * a list.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    process: ProcessItemData;
    isInList?: boolean;
}>();

// ----------[ Computed ]----------

const runningId = computed(() => (props.process.state.runningSince === null ? null : props.process.id));
</script>

<template>
    <ProcessState :state="process.state" />
    <template v-if="process.memory">
        <span class="ml-2" :class="{ 'max-sm:hidden': isInList }">
            <ProcessMemory :memory="process.memory" :running-id="runningId" side="right" />
            ·
        </span>
    </template>
    <span :class="process.memory ? ['ml-1', { 'max-sm:ml-2': isInList }] : 'ml-2'">{{ process.facts }}</span>
</template>
