<script setup lang="ts">
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { MachinePresenceData, MachineRoomLineData, MachineRowData } from "@generated/types/machines";
import { translate } from "@shared/translate";
import MachineStatus from "./MachineStatus.vue";

/**
 * One machine in the list: its name, which opens it, what it may do with whether that is up, and its agents and memory.
 */

// ----------[ Setup ]----------

defineProps<{
    machine: MachineRowData;
    presence?: MachinePresenceData;
    room?: MachineRoomLineData;
}>();
</script>

<template>
    <SettingsItem :title="machine.name" :line="room?.line" :href="machine.href" data-machine-item>
        <template #under>
            <template v-if="presence?.runsProcesses">
                <div class="flex flex-wrap items-center gap-x-2 text-small text-text-3">
                    {{ translate("machines.frontend.runs_processes") }}
                    <MachineStatus :status="presence.runsProcesses" />
                </div>
            </template>
            <template v-if="presence?.hostsAgents">
                <div class="flex flex-wrap items-center gap-x-2 text-small text-text-3">
                    {{ translate("machines.frontend.hosts_agents") }}
                    <MachineStatus :status="presence.hostsAgents" />
                </div>
            </template>
            <template v-if="presence?.updateNotice">
                <p class="m-0 text-field text-tone-warn">{{ presence.updateNotice }}</p>
            </template>
        </template>
        <Menu :label="translate('machines.frontend.actions')">
            <PageActionMenuItem :action="machine.remove" />
        </Menu>
    </SettingsItem>
</template>
