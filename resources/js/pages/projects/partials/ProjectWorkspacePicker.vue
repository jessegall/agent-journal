<script setup lang="ts">
import Button from "@components/button/Button.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SettingRow from "@components/display/SettingRow.vue";
import { sendPageAction } from "@shared/pageActions";
import type { ProjectAgentRow, WorkspaceMode } from "@shared/CoreTypes";
import { choose } from "@generated/routes/connections/projects/agents";

/**
 * One agent beside a project: Add to project for an agent that works elsewhere, and for one that works here the choice
 * of working in the folder itself or in its own worktree, where the folder offers worktrees. A running session
 * refuses the change until it ends.
 */
const props = defineProps<{
    agent: ProjectAgentRow;
    projectId: string;
    projectLabel: string;
    isWritable: boolean;
    allowsWorktrees: boolean;
}>();

const MODES: readonly { value: WorkspaceMode; label: string }[] = [
    { value: "direct", label: "Folder" },
    { value: "worktree", label: "Own worktree" },
];

function giveFolder(mode: WorkspaceMode): void {
    sendPageAction(choose({ project: props.projectId, agent: props.agent.id }), { mode }, { only: ["shown"] });
}
</script>

<template>
    <SettingRow :title="agent.name" :hint="agent.line" data-project-agent>
        <!-- The controls and the notes stack in one column that wraps within the row. -->
        <div class="flex max-w-md flex-col items-end gap-1">
            <div class="flex items-center gap-2">
                <template v-if="!agent.worksHere">
                    <Button size="small" variant="bordered" data-give-folder @click="giveFolder('direct')"
                        >Add to project</Button
                    >
                </template>
                <template v-if="agent.worksHere && allowsWorktrees && agent.mode">
                    <SegmentedControl
                        :model-value="agent.mode"
                        :label="`${agent.name}: where in ${projectLabel}`"
                        :items="MODES"
                        :data-project-mode="agent.id"
                        @update:model-value="giveFolder"
                    />
                </template>
            </div>
            <template v-if="agent.worksHere && agent.mode === 'worktree'">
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
    </SettingRow>
</template>
