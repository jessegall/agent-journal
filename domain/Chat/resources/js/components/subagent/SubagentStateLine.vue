<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { SubagentStateData } from "@generated/types/chat";

/**
 * How a subagent is doing now, with how long it works; below what stands higher in the chat only that it was read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    state: SubagentStateData | null;
}>();

const READ = translate("chat.frontend.list.subagent.read");
const MINUTE = 60_000;
const HOUR = 60;

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const status = computed(() => props.state?.status ?? "read");

const label = computed(() => {
    if (props.state === null) return READ;
    if (props.state.workingSince === null) return props.state.label;

    const minutes = Math.floor((now.value.getTime() - Date.parse(props.state.workingSince)) / MINUTE);

    if (minutes < 1) return props.state.label;

    if (minutes < HOUR) {
        return translate("chat.frontend.list.subagent.minutes", { label: props.state.label, count: minutes });
    }

    return translate("chat.frontend.list.subagent.hours", {
        label: props.state.label,
        hours: Math.floor(minutes / HOUR),
        minutes: minutes % HOUR,
    });
});

const icon = computed(() => {
    if (status.value === "waiting") return "clock";

    return status.value === "interrupted" ? "stop" : "tick";
});
</script>

<template>
    <span class="flex min-w-0 items-center gap-1.5 text-small text-text-3" data-subagent-state :data-status="status">
        <template v-if="status === 'running'">
            <span class="size-1.5 flex-none rounded-full bg-tone-work motion-safe:animate-pulse" />
        </template>
        <template v-else>
            <Icon :name="icon" :size="13" class="flex-none" :class="{ 'text-tone-good': status === 'finished' }" />
        </template>
        <span>{{ label }}</span>
    </span>
</template>
