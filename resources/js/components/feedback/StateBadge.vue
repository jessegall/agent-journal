<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import type { StateTone } from "@/generated/types/core";

/**
 * A short state beside a record, such as Working: a dot and the word in its tone; a state waiting to start has a hollow
 * dot, and a busy dot, or any that `pulses`, goes up and down, but not under reduced motion or when it `isStill`. In a
 * list a good or a waiting one that `isQuiet` has only its dot in the tone. One that `spins` turns a ring instead.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    tone: StateTone;
    pulses?: boolean;
    isStill?: boolean;
    isQuiet?: boolean;
    spins?: boolean;
}>();

const TONES: Record<StateTone, string> = {
    good: "text-tone-good",
    warn: "text-tone-warn",
    danger: "text-danger",
    busy: "text-tone-work",
    quiet: "text-text-4",
    waiting: "text-text-4",
};
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-small" :class="TONES[tone]" data-state-badge>
        <template v-if="spins">
            <Spinner />
        </template>
        <template v-else-if="tone === 'waiting'">
            <span class="size-[7px] rounded-full border-[1.5px] border-current bg-transparent" aria-hidden="true" />
        </template>
        <template v-else>
            <span
                class="size-1.5 rounded-full bg-current"
                :class="{ 'animate-pulse motion-reduce:animate-none': !isStill && (tone === 'busy' || pulses) }"
                aria-hidden="true"
            />
        </template>
        <span :class="{ 'text-text-2': isQuiet && (tone === 'good' || tone === 'waiting') }">{{ label }}</span>
    </span>
</template>
