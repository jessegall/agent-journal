<script setup lang="ts">
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import LinkedText from "@components/text/LinkedText.vue";
import type { PhaseViewData } from "@generated/types/plans";
import PlanProgressLine from "../progress/PlanProgressLine.vue";

/**
 * One phase of a plan: its number, title, goal, how many of its tasks are done and Add task on the left, its tasks on
 * the right.
 * The phase now is marked; a finished phase folds to one line until its tasks are shown.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    phase: PhaseViewData;
    showTasksLabel: string;
}>();

// ----------[ State ]----------

const isOpen = ref(!props.phase.isFinished);
</script>

<template>
    <section
        class="grid grid-cols-1 gap-3 rounded-card border p-4 @2xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]"
        :class="phase.isCurrent ? 'border-tone-work' : 'border-border-2'"
        :data-phase-block="phase.label"
    >
        <div class="flex min-w-0 flex-col gap-1">
            <p class="text-small text-text-3">{{ phase.label }}</p>
            <h4 class="font-semibold text-text">{{ phase.title }}</h4>
            <p class="text-body text-text-2"><LinkedText :text="phase.goal" /></p>
            <PlanProgressLine class="text-small text-text-3" :line="phase.progressLine" :progress="phase.progress" />
            <PageActionButton class="mt-1 self-start" :action="phase.addTask" data-phase-add-task />
        </div>
        <div class="min-w-0">
            <template v-if="isOpen">
                <ReaderLines :lines="phase.tasks" :is-inset="false" />
            </template>
            <template v-else>
                <GhostButton size="small" data-phase-show-tasks @click="isOpen = true">
                    {{ showTasksLabel }}
                </GhostButton>
            </template>
        </div>
    </section>
</template>
