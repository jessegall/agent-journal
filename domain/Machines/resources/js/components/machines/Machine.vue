<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import AgentActivity from "@components/health/AgentActivity.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsHeading from "@components/settings/SettingsHeading.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { MachinePage } from "@generated/types/machines";
import { translate } from "@shared/translate";
import MachineLimit from "./MachineLimit.vue";
import MachineLines from "./MachineLines.vue";
import MachineName from "./MachineName.vue";
import MachineRight from "./MachineRight.vue";

/**
 * One machine of the user: its name, the command that waits for it, what it may do with whether that is up, and removing it.
 */

// ----------[ Types ]----------

type MachineValues = Pick<MachinePage, "name" | "rights" | "presence" | "lines" | "room" | "allowed" | "agentActivity">;

// ----------[ Setup ]----------

const props = defineProps<MachineValues>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const connects = computed(() =>
    [props.rights.hostsAgents.connect, props.rights.runsProcesses.connect].filter((action) => action !== null),
);
</script>

<template>
    <div data-machine>
        <SettingsHeading :title="name.name" />
        <MachineName :machine="name" />
        <template v-if="presence.updateNotice">
            <SettingsItem :title="presence.updateNotice" :line="translate('machines.frontend.status_advice')">
                <template #lead><Icon name="warning" :size="16" class="text-tone-warn" /></template>
            </SettingsItem>
        </template>
        <MachineLines :lines="lines" :actions="connects" />
        <MachineRight
            :title="translate('machines.frontend.runs_processes')"
            :right="rights.runsProcesses"
            :status="presence.runsProcesses"
        >
            <template v-if="rights.runsProcesses.isOn" #default>
                <template v-if="allowed.allowed">
                    <p class="m-0">{{ allowed.allowed }}</p>
                </template>
                <template v-if="allowed.asks">
                    <p class="m-0 text-tone-warn">{{ allowed.asks }}</p>
                </template>
                <template v-if="allowed.allow">
                    <PageActionButton class="self-start" :action="allowed.allow" is-outlined />
                </template>
                <p class="m-0">{{ translate("machines.frontend.who") }}</p>
            </template>
        </MachineRight>
        <MachineRight
            :title="translate('machines.frontend.hosts_agents')"
            :right="rights.hostsAgents"
            :status="presence.hostsAgents"
        >
            <template v-if="rights.hostsAgents.isOn && room.line" #default>
                <p class="m-0">{{ room.line }}</p>
            </template>
        </MachineRight>
        <template v-if="rights.hostsAgents.isOn">
            <MachineLimit :room="room" />
        </template>
        <AgentActivity :activity="agentActivity" :subject="room.id" />
        <SettingsContent>
            <PageActionButton :action="rights.remove" is-outlined />
        </SettingsContent>
    </div>
</template>
