<script setup lang="ts">
import NumberedStep from "@library/NumberedStep";
import StepList from "@library/StepList";
import type { SequenceRunRow } from "@generated/types/sequences";

/**
 * The run chosen in the list: its sequence, its state, and each step marked done, current or waiting.
 */
defineProps<{ run: SequenceRunRow }>();

function stateWord(row: SequenceRunRow): string {
    return row.status.charAt(0).toUpperCase() + row.status.slice(1);
}

function markOf(row: SequenceRunRow, position: number): string {
    if (row.status !== "running") return row.status === "finished" ? "Done" : "Not done";
    if (position === row.currentStep) return "Current";

    return position < row.currentStep ? "Done" : "Waiting";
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
