<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import type { MachinePage } from "@generated/types/machines";
import { translate } from "@shared/translate";
import MachineLimit from "./MachineLimit.vue";
import MachineLines from "./MachineLines.vue";
import MachineName from "./MachineName.vue";
import MachineRight from "./MachineRight.vue";

// ----------[ Setup ]----------

const props = defineProps<Pick<MachinePage, "name" | "rights" | "presence" | "lines" | "room" | "allowed">>();

// ----------[ Computed ]----------

const connects = computed(() =>
    [props.rights.hostsAgents.connect, props.rights.runsProcesses.connect].filter((action) => action !== null),
);
</script>

<template>
    <div class="px-settings pt-5.5 pb-8" data-machine>
        <h2 class="m-0 truncate text-title font-medium">{{ name.name }}</h2>
        <MachineName :machine="name" />
        <p v-if="presence.updateNotice" class="text-tone-warn">{{ presence.updateNotice }}</p>
        <p v-if="presence.updateNotice" class="text-text-3">{{ translate("machines.frontend.status_advice") }}</p>
        <MachineLines :lines="lines" :actions="connects" />
        <MachineRight
            :title="translate('machines.frontend.runs_processes')"
            :right="rights.runsProcesses"
            :status="presence.runsProcesses"
        >
            <template v-if="rights.runsProcesses.isOn">
                <p v-if="allowed.allowed" class="text-text-3">{{ allowed.allowed }}</p>
                <p v-if="allowed.walls" class="text-text-3">{{ allowed.walls }}</p>
                <p class="text-text-3">{{ translate("machines.frontend.who") }}</p>
            </template>
        </MachineRight>
        <MachineRight
            :title="translate('machines.frontend.hosts_agents')"
            :right="rights.hostsAgents"
            :status="presence.hostsAgents"
        >
            <template v-if="rights.hostsAgents.isOn">
                <p class="text-text-3">{{ room.line }}</p>
                <MachineLimit :room="room" />
            </template>
        </MachineRight>
        <div class="mt-4">
            <PageActionButton :action="rights.remove" is-outlined />
        </div>
    </div>
</template>
