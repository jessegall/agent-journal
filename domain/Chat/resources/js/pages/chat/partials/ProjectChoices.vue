<script setup lang="ts">
import ChipButton from "@components/button/ChipButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import ChoiceFieldset from "@components/form/ChoiceFieldset.vue";
import Toggle from "@components/form/Toggle.vue";
import HintText from "@components/Text/HintText.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { NewChatPage } from "@generated/types/chat";
import type { WorkspaceMode } from "@shared/CoreTypes";
import { computed } from "vue";
import type { useProjectChoices } from "../../../composables/useProjectChoices";

const props = defineProps<{
    projects: NewChatPage["projectChoices"];
    choices: ReturnType<typeof useProjectChoices>;
    disabled: boolean;
}>();

const modes: readonly { value: WorkspaceMode; label: string }[] = [
    { value: "direct", label: "Folder" },
    { value: "worktree", label: "Worktree" },
];

const items = computed(() =>
    props.projects.map((project) => ({
        ...project,
        choice: props.choices.chosen.value.find((choice) => choice.projectId === project.id),
    })),
);
</script>

<template>
    <ChoiceFieldset legend="Projects" data-project-choices>
        <template v-for="project in items" :key="project.id">
            <div class="flex flex-wrap items-center gap-2" data-project-choice>
                <Toggle
                    :label="project.label"
                    :model-value="project.choice !== undefined"
                    :disabled="disabled || (!project.isReady && project.choice === undefined)"
                    @update:model-value="(isOn) => choices.toggle(project.id, isOn)"
                />
                <span class="flex-1 text-body">{{ project.label }}</span>
                <template v-if="!project.isReady">
                    <StateBadge label="Not ready" tone="warn" />
                </template>
                <template v-if="project.choice !== undefined">
                    <template v-if="project.isReady && project.allowsWorktrees">
                        <SegmentedControl
                            :label="`Where in ${project.label}`"
                            :items="modes"
                            :model-value="project.choice.mode"
                            :disabled="disabled"
                            @update:model-value="(mode) => choices.setMode(project.id, mode)"
                        />
                    </template>
                    <ChipButton
                        :pressed="choices.body.value.mainProjectId === project.id"
                        :disabled="disabled"
                        data-starts-here
                        @click="choices.makeMain(project.id)"
                    >
                        Starts here
                    </ChipButton>
                </template>
            </div>
        </template>
        <template v-if="choices.chosen.value.length === 0">
            <HintText data-works-in-scratch>Works in scratch.</HintText>
        </template>
    </ChoiceFieldset>
</template>
