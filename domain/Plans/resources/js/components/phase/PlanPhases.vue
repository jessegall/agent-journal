<script setup lang="ts">
import ActionForms from "@components/dialog/ActionForms.vue";
import TitledSection from "@components/display/TitledSection.vue";
import PhaseBlock from "./PhaseBlock.vue";
import PhaseProgress from "./PhaseProgress.vue";
import type { PlanPhasesData } from "@generated/types/plans";

/**
 * A plan's phases: the progress split by phase, then each phase with its goal, its tasks and Add task, whose forms it
 * offers to the actions inside it.
 */

// ----------[ Setup ]----------

defineProps<{
    phases: PlanPhasesData;
}>();
</script>

<template>
    <ActionForms :forms="phases.forms">
        <TitledSection :title="phases.title" :level="3" compact is-inset data-plan-phases>
            <div class="@container flex flex-col gap-4 px-6">
                <PhaseProgress :phases="phases.phases" />
                <template v-for="phase in phases.phases" :key="phase.label">
                    <PhaseBlock :phase="phase" :show-tasks-label="phases.showTasksLabel" />
                </template>
            </div>
        </TitledSection>
    </ActionForms>
</template>
