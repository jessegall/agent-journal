<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";

/**
 * How far a step of a start is, 16 px: a dot before it, a turning ring while it runs, a tick once it is done and a cross
 * when it failed. The ring is a filled dot for a user who asked for less motion.
 */

// ----------[ Setup ]----------

defineProps<{
    status: "waiting" | "running" | "done" | "failed";
    size?: "compact" | "normal";
}>();
</script>

<template>
    <template v-if="size === 'compact'">
        <span class="grid size-4 flex-none place-items-center">
            <SwitchCase :value="status">
                <template #running><Spinner /></template>
                <template #done><Icon name="tick" :size="14" class="text-tone-good" /></template>
                <template #failed><Icon name="close" :size="14" /></template>
                <template #waiting><span class="size-1.5 rounded-full bg-current" /></template>
            </SwitchCase>
        </span>
    </template>
    <template v-else>
        <svg
            class="flex-none"
            width="16"
            height="16"
            viewBox="0 0 16 16"
            fill="none"
            stroke="currentColor"
            stroke-width="1.6"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
            :data-start-mark="status"
        >
            <template v-if="status === 'waiting'">
                <circle cx="8" cy="8" r="2.4" fill="currentColor" stroke="none" opacity="0.45" />
            </template>
            <template v-if="status === 'running'">
                <circle class="motion-reduce:hidden" cx="8" cy="8" r="5" opacity="0.25" />
                <path class="start-turn motion-reduce:hidden" d="M8 3a5 5 0 0 1 5 5" />
                <circle class="hidden motion-reduce:block" cx="8" cy="8" r="3" fill="currentColor" stroke="none" />
            </template>
            <template v-if="status === 'done'">
                <path class="text-tone-good" d="M3.8 8.4l2.8 2.8 5.6-6" />
            </template>
            <template v-if="status === 'failed'">
                <path d="M4.5 4.5l7 7M11.5 4.5l-7 7" />
            </template>
        </svg>
    </template>
</template>

<style>
.start-turn {
    transform-origin: 8px 8px;
    animation: start-turn 900ms linear infinite;
}

@keyframes start-turn {
    to {
        transform: rotate(360deg);
    }
}
</style>
