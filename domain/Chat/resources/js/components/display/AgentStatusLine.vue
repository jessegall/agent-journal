<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { runTime } from "@shared/format";
import RollingCommand from "./RollingCommand.vue";
import RollTransition from "./RollTransition.vue";

/**
 * An agent's state and one line of detail, with elapsed time while a tool runs.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    tone: "quiet" | "waiting";
    pulses?: boolean;
    badge?: "fitted" | "steady" | "wide";
    hidesBadge?: boolean;
    command?: { title: string; subject: string } | null;
    note?: string | null;
    isStarting?: boolean;
    runningSince?: string | null;
}>();

const BADGES = {
    fitted: "",
    steady: "min-w-16 whitespace-nowrap",
    wide: "w-28",
};

// ----------[ State ]----------

const clock = ref(Date.now());

// ----------[ Computed ]----------

const elapsed = computed(() => {
    if (!props.runningSince) return null;

    return runTime(Math.max(0, clock.value - Date.parse(props.runningSince)));
});

// ----------[ Lifecycle ]----------

onMounted(() => {
    watch(
        () => props.runningSince,
        (since, _previous, onCleanup) => {
            if (!since) return;

            const tick = () => (clock.value = Date.now());
            tick();
            const timer = window.setInterval(tick, 1000);
            onCleanup(() => window.clearInterval(timer));
        },
        { immediate: true },
    );
});
</script>

<template>
    <div class="flex h-6 min-w-0 flex-1 items-center gap-2.5 overflow-hidden">
        <StateBadge
            role="status"
            class="flex-none transition-opacity duration-(--duration-hover)"
            :class="[BADGES[badge ?? 'fitted'], { 'opacity-0': hidesBadge }]"
            :label="label"
            :tone="tone"
            :pulses="pulses"
            data-chat-state
        />
        <RollTransition>
            <template v-if="command">
                <RollingCommand
                    :key="command.title"
                    :title="command.title"
                    :subject="command.subject"
                    class="flex-1 font-mono text-meta font-medium text-text-4/80"
                    data-chat-activity-line
                />
            </template>
            <template v-else-if="note">
                <span
                    :key="isStarting ? 'start' : 'note'"
                    class="min-w-0 flex-1 truncate text-small text-text-4"
                    :class="{ 'chat-start-line': isStarting }"
                    :title="note"
                    data-chat-agent-note
                >
                    {{ note }}
                </span>
            </template>
        </RollTransition>
        <template v-if="elapsed">
            <span class="flex-none text-small text-text-3 tabular-nums" aria-hidden="true" data-agent-elapsed>
                {{ elapsed }}
            </span>
        </template>
    </div>
</template>
