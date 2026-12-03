<script setup lang="ts">
import { computed } from "vue";
import { type AgentState, agentStateWords } from "@components/display/agentState";

/**
 * A round mark beside a word: 6 px in the default, brand or solid tone, or a hollow 7 px ring, hidden from assistive
 * technology as the word beside it carries the meaning. Given an agent's state it is 8 px in that state's colour and
 * names the state itself, for the one dot above the composer.
 */
const props = withDefaults(defineProps<{ tone?: "default" | "brand" | "solid" | "hollow"; state?: AgentState }>(), {
    tone: "default",
    state: undefined,
});

const word = computed(() => (props.state === undefined ? undefined : agentStateWords[props.state]));
</script>

<template>
    <template v-if="state !== undefined">
        <span
            role="img"
            :aria-label="word"
            :title="word"
            class="inline-block size-2 shrink-0 rounded-full"
            :class="{
                'bg-status-idle': state === 'idle',
                'bg-status-working': state === 'working',
                'bg-status-waiting': state === 'waiting',
                'bg-status-failed': state === 'failed',
            }"
            :data-dot-state="state"
        />
    </template>
    <template v-else>
        <span
            aria-hidden="true"
            class="inline-block shrink-0 rounded-full"
            :class="{
                'size-1.5 bg-text-4': tone === 'default',
                'size-1.5 bg-brand': tone === 'brand',
                'size-1.5 bg-text-3': tone === 'solid',
                'size-1.75 border-[1.5px] border-text-4 bg-transparent': tone === 'hollow',
            }"
        />
    </template>
</template>
