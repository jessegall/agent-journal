<script setup lang="ts">
import Button from "@library/Button";
import SegmentedControl from "@library/SegmentedControl";
import SettingRow from "@library/SettingRow";
import { sendPageAction } from "@library/pageActions";
import { newRequestId } from "@library/requestId";
import type { ProjectAccessSetting, ProjectAgentRow } from "@library/CoreTypes";
import { edit } from "@generated/routes/connections/projects/grants";
import { choose } from "@generated/routes/connections/projects/agents";
import { cancel } from "@generated/routes/connections/projects/changes";

/**
 * One agent beside a project, with the access the owner sets for it there (Off or Read only), a button that moves an
 * agent with a grant to work here, now or once its session left, and one that cancels a change still waiting; a
 * refusal, such as agents still working in the project, shows as the page's error.
 */
const props = defineProps<{ agent: ProjectAgentRow; projectId: string; projectLabel: string }>();

const CHOICES: readonly { value: ProjectAccessSetting; label: string }[] = [
    { value: "off", label: "Off" },
    { value: "read_only", label: "Read only" },
];

function setAccess(access: ProjectAccessSetting): void {
    sendPageAction(edit({ project: props.projectId, agent: props.agent.id }), { access }, { only: ["shown"] });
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
                :items="CHOICES"
                :data-project-grant="agent.id"
                @update:model-value="setAccess"
            />
        </div>
    </SettingRow>
</template>
