<script setup lang="ts">
import SegmentedControl from "@library/SegmentedControl";
import SettingRow from "@library/SettingRow";
import { sendPageAction } from "@library/pageActions";
import type { ProjectAccessSetting, ProjectAgentRow } from "@library/CoreTypes";
import { edit } from "@generated/routes/connections/projects/grants";

/**
 * One agent beside a project, with the access the owner sets for it there: Off or Read only, sent at once; a refusal,
 * such as agents still working in the project, shows as the page's error.
 */
const props = defineProps<{ agent: ProjectAgentRow; projectId: string; projectLabel: string }>();

const CHOICES: readonly { value: ProjectAccessSetting; label: string }[] = [
    { value: "off", label: "Off" },
    { value: "read_only", label: "Read only" },
];

function choose(access: ProjectAccessSetting): void {
    sendPageAction(edit({ project: props.projectId, agent: props.agent.id }), { access }, { only: ["shown"] });
}
</script>

<template>
    <SettingRow :title="agent.name" :hint="agent.line" data-project-agent>
        <SegmentedControl
            :model-value="agent.access"
            :label="`${agent.name}: ${projectLabel}`"
            :items="CHOICES"
            :data-project-grant="agent.id"
            @update:model-value="choose"
        />
    </SettingRow>
</template>
