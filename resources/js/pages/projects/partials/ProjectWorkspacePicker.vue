<script setup lang="ts">
import Button from "@components/button/Button.vue";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SettingItem from "@components/display/SettingItem.vue";
import { sendPageAction } from "@shared/pageActions";
import { PROJECT_AGENT_PROPS } from "@shared/projectReaderProps";
import type { ProjectAgentItem, WorkspaceMode } from "@shared/CoreTypes";
import { choose, leave } from "@generated/routes/connections/projects/agents";

/**
 * One agent beside a project: Add to project for an agent that works elsewhere, and for one that works here the choice
 * of working in the folder itself or in its own worktree, where the folder offers worktrees. A running session
 * refuses the change until it ends.
 */
const props = defineProps<{
    agent: ProjectAgentItem;
    projectId: string;
    projectLabel: string;
    isWritable: boolean;
    allowsWorktrees: boolean;
    isReady: boolean;
}>();

const MODES: readonly { value: WorkspaceMode; label: string }[] = [
    { value: "direct", label: "Folder" },
    { value: "worktree", label: "Own worktree" },
];

function giveFolder(mode: WorkspaceMode): void {
    sendPageAction(choose({ project: props.projectId, agent: props.agent.id }), { mode }, { only: PROJECT_AGENT_PROPS });
}
function removeFolder(): void {
    sendPageAction(leave({ project: props.projectId, agent: props.agent.id }), {}, { only: PROJECT_AGENT_PROPS });
}
</script>

<template>
    <SettingItem :title="agent.name" :hint="agent.line" data-project-agent>
        <!-- The controls and the notes stack in one column that wraps within the row. -->
        <div class="flex max-w-md flex-col items-end gap-1">
            <div class="flex items-center gap-2">
                <template v-if="!agent.worksHere && isReady">
                    <Button size="small" variant="bordered" data-give-folder @click="giveFolder('direct')"
                        >Add to project</Button
                    >
                </template>
                <template v-if="agent.worksHere && isReady && allowsWorktrees && agent.mode">
                    <SegmentedControl
                        :model-value="agent.mode"
                        :label="`${agent.name}: where in ${projectLabel}`"
                        :items="MODES"
                        :data-project-mode="agent.id"
                        @update:model-value="giveFolder"
                    />
                </template>
                <template v-if="agent.isMain">
                    <span class="text-small text-text-3">Main project</span>
                </template>
                <template v-if="agent.worksHere">
                    <ConfirmAction
                        label="Remove from project"
                        :question="`${agent.name} will stop working in ${projectLabel} and keep its other projects.`"
                        confirm-label="Remove"
                        @confirm="removeFolder"
                    />
                </template>
            </div>
            <template v-if="isReady && allowsWorktrees">
                <p class="text-small text-text-3" data-worktree-note>
                    {{
                        isWritable
                            ? "Its worktree shares the repository: it can change branches and Git settings for all of it."
                            : "Its worktree shares the repository's history and settings, read only."
                    }}
                </p>
            </template>
            <template v-if="agent.worksHere && !isWritable">
                <p class="text-small text-text-3" data-read-only-note>
                    The folder did not pass the write check, so {{ agent.name }} reads it without changing it.
                </p>
            </template>
        </div>
    </SettingItem>
</template>
