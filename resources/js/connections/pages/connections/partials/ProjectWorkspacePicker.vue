<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@library/Button";
import SegmentedControl from "@library/SegmentedControl";
import SettingRow from "@library/SettingRow";
import { sendPageAction } from "@library/pageActions";
import { newRequestId } from "@library/requestId";
import type { ProjectAccessSetting, ProjectAgentRow, WorkspaceMode } from "@library/CoreTypes";
import { edit } from "@generated/routes/connections/projects/grants";
import { choose } from "@generated/routes/connections/projects/agents";
import { cancel } from "@generated/routes/connections/projects/changes";

/**
 * One agent beside a project: its access there (Off, Read only, and Writes on a folder that passed the write check,
 * asked once first), Work here for an agent granted it, and Cancel change for a move that still waits.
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

const READ_CHOICES: readonly { value: ProjectAccessSetting; label: string }[] = [
    { value: "off", label: "Off" },
    { value: "read_only", label: "Read only" },
];

const choices = computed(() =>
    props.isWritable ? [...READ_CHOICES, { value: "writable" as const, label: "Writes" }] : READ_CHOICES,
);

const askingWrites = ref(false);

function setAccess(access: ProjectAccessSetting): void {
    if (access === "writable") {
        askingWrites.value = true;

        return;
    }

    send(access, props.agent.mode);
}

function allowWrites(): void {
    askingWrites.value = false;
    send("writable", props.agent.mode);
}

function setMode(mode: WorkspaceMode): void {
    send(props.agent.access, mode);
}

function send(access: ProjectAccessSetting, mode: WorkspaceMode): void {
    sendPageAction(edit({ project: props.projectId, agent: props.agent.id }), { access, mode }, { only: ["shown"] });
}

function moveHere(): void {
    sendPageAction(
        choose({ project: props.projectId, agent: props.agent.id }),
        { requestId: newRequestId() },
        { only: ["shown"] },
    );
}

function cancelChange(change: string): void {
    sendPageAction(cancel({ agent: props.agent.id, change }), {}, { only: ["shown"] });
}
</script>

<template>
    <SettingRow :title="agent.name" :hint="agent.line" data-project-agent>
        <!-- The controls, the worktree note and the writes warning stack in one column that wraps within the row. -->
        <div class="flex max-w-md flex-col items-end gap-1">
            <div class="flex items-center gap-2">
                <template v-if="agent.waitingChangeId">
                    <Button size="small" variant="bordered" data-cancel-change @click="cancelChange(agent.waitingChangeId)"
                        >Cancel change</Button
                    >
                </template>
                <template v-if="agent.canMoveHere">
                    <Button size="small" variant="bordered" data-move-here @click="moveHere">Work here</Button>
                </template>
                <SegmentedControl
                    :model-value="agent.access"
                    :label="`${agent.name}: ${projectLabel}`"
                    :items="choices"
                    :data-project-grant="agent.id"
                    @update:model-value="setAccess"
                />
                <template v-if="allowsWorktrees && agent.access !== 'off'">
                    <SegmentedControl
                        :model-value="agent.mode"
                        :label="`${agent.name}: where in ${projectLabel}`"
                        :items="MODES"
                        :data-project-mode="agent.id"
                        @update:model-value="setMode"
                    />
                </template>
            </div>
            <template v-if="agent.mode === 'worktree' && agent.access !== 'off'">
                <p class="text-small text-text-3" data-worktree-note>
                    {{
                        agent.access === "writable"
                            ? "Its worktree shares the repository: it can change branches and Git settings for all of it."
                            : "Its worktree shares the repository's history and settings, read only."
                    }}
                </p>
            </template>
            <template v-if="askingWrites">
                <div
                    role="alertdialog"
                    aria-label="Allow writes"
                    class="flex flex-wrap items-center justify-end gap-2"
                    data-writes-warning
                    @keydown.escape.prevent="askingWrites = false"
                >
                    <span class="text-small text-text-2"
                        >{{ agent.name }} can then change the live folder, its Git hooks, branches and Git settings.</span
                    >
                    <Button variant="bordered" size="small" @click="askingWrites = false">Cancel</Button>
                    <Button variant="danger" size="small" data-allow-writes @click="allowWrites">Allow writes</Button>
                </div>
            </template>
        </div>
    </SettingRow>
</template>
