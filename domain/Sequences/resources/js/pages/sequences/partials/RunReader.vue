<script setup lang="ts">
import NumberedStep from "./NumberedStep.vue";
import StepList from "./StepList.vue";
import type { SequenceRunItem } from "@generated/types/sequences";

/**
 * The run chosen in the list: its sequence, its state, and each step marked done, current or waiting.
 */
defineProps<{ run: SequenceRunItem }>();

function stateWord(item: SequenceRunItem): string {
    return item.status.charAt(0).toUpperCase() + item.status.slice(1);
}

function markOf(item: SequenceRunItem, position: number): string {
    if (item.status !== "running") return item.status === "finished" ? "Done" : "Not done";
    if (position === item.currentStep) return "Current";

    return position < item.currentStep ? "Done" : "Waiting";
}
</script>

<template>
    <article class="space-y-3 p-4" data-run-reader>
        <p class="font-mono text-small text-text-3">sequence run {{ run.number }}</p>
        <h2 class="text-title font-semibold">{{ run.name }}</h2>
        <p class="text-text-2">State: {{ stateWord(run) }}</p>
        <StepList data-run-steps>
            <template v-for="(title, index) in run.steps" :key="index">
                <NumberedStep
                    :number="index + 1"
                    class="items-center"
                    :aria-current="markOf(run, index + 1) === 'Current' ? 'step' : undefined"
                >
                    <span class="flex-1">{{ title }}</span>
                    <span class="text-small text-text-3">{{ markOf(run, index + 1) }}</span>
                </NumberedStep>
            </template>
        </StepList>
    </article>
</template>
