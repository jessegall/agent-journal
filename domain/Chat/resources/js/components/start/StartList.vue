<script setup lang="ts">
import { computed } from "vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import StartDrawing from "./StartDrawing.vue";
import type { AgentStartStatus } from "@generated/types/agents";
import type { AgentStartData } from "@generated/types/chat";

/**
 * Several agents that start at once: a drawing for each of up to three, and a line for each of more.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    starts: AgentStartData[];
}>();

const DRAWINGS_LIMIT = 3;

const LOOKS: Record<AgentStartStatus, string> = {
    running: "text-text-2",
    finished: "text-tone-good",
    failed: "text-danger",
    abandoned: "text-text-3",
};

// ----------[ Computed ]----------

const isDrawn = computed(() => props.starts.length <= DRAWINGS_LIMIT);
</script>

<template>
    <template v-if="isDrawn">
        <ul class="mt-3.5 grid max-w-140 grid-cols-3 gap-2" data-start-rooms>
            <template v-for="start in starts" :key="start.id">
                <li
                    class="min-w-0 rounded-card border border-line bg-bg-2 p-2 text-body @min-[480px]:p-2.5"
                    :data-waits-for="start.wait?.reason"
                    :data-wait-next="start.wait?.next"
                >
                    <StartDrawing :start="start" class="mb-2" />
                    <b class="block truncate font-medium">{{ start.name }}</b>
                    <span class="block min-h-8.5 text-small text-balance" :class="LOOKS[start.status]">
                        {{ start.line }}
                    </span>
                </li>
            </template>
        </ul>
    </template>
    <template v-else>
        <ul class="mt-2 max-w-120 divide-y divide-line" data-start-lines>
            <template v-for="start in starts" :key="start.id">
                <li
                    class="flex min-h-8.5 items-center gap-2.5 text-body"
                    :data-waits-for="start.wait?.reason"
                    :data-wait-next="start.wait?.next"
                >
                    <span
                        class="flex-none text-text"
                        :class="{ 'start-waits': start.status === 'running', 'opacity-40': start.status === 'failed' }"
                    >
                        <DriverIcon :mark="start.mark" :size="14" />
                    </span>
                    <b class="truncate font-medium">{{ start.name }}</b>
                    <span class="ml-auto flex-none text-small" :class="LOOKS[start.status]">{{ start.line }}</span>
                </li>
            </template>
        </ul>
    </template>
</template>
