<script setup lang="ts">
import { onUnmounted, ref, watch } from "vue";
import type { PanelItemFocusData } from "@/generated/types/core";

/**
 * The dot of an item an agent has in focus. It moves while that agent works and stands still once it rests for three
 * seconds, so it does not blink between two turns.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    focus: PanelItemFocusData;
}>();

const REST = 3000;

// ----------[ State ]----------

const isAlive = ref(false);
let timer: number | undefined;

// ----------[ Watchers ]----------

watch(
    () => props.focus.isWorking,
    (works) => {
        window.clearTimeout(timer);

        if (works) isAlive.value = true;
        else timer = window.setTimeout(() => (isAlive.value = false), REST);
    },
    { immediate: true },
);

// ----------[ Lifecycle ]----------

onUnmounted(() => window.clearTimeout(timer));
</script>

<template>
    <span class="relative size-1.5 flex-none self-center" data-panel-item-focus :data-alive="isAlive || undefined">
        <span
            class="absolute inset-0 rounded-full"
            :class="isAlive ? 'bg-tone-work' : 'bg-text-4'"
            aria-hidden="true"
        />
        <template v-if="isAlive">
            <span
                class="absolute inset-0 rounded-full bg-tone-work motion-safe:animate-ping motion-reduce:hidden"
                aria-hidden="true"
            />
        </template>
        <span class="sr-only">{{ focus.label }}</span>
    </span>
</template>
