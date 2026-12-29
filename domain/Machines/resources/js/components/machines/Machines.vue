<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import type { MachinesPage } from "@generated/types/machines";
import { translate } from "@shared/translate";
import MachineLines from "./MachineLines.vue";
import MachineStatus from "./MachineStatus.vue";

// ----------[ Setup ]----------

const props = defineProps<
    Pick<
        MachinesPage,
        | "machines"
        | "presences"
        | "rooms"
        | "serviceNotice"
        | "lines"
        | "oldPaths"
        | "removed"
        | "browserWarning"
        | "connectMachine"
        | "connectHosting"
    >
>();

// ----------[ Computed ]----------

const rows = computed(() =>
    props.machines.map((machine) => ({
        machine,
        presence: props.presences.find((presence) => presence.id === machine.id),
        room: props.rooms.find((room) => room.id === machine.id),
    })),
);
</script>

<template>
    <div class="px-settings pt-5.5 pb-8" data-machines>
        <Link v-if="serviceNotice" :href="serviceNotice.href" class="mb-3 block text-tone-warn">
            {{ serviceNotice.text }}
        </Link>
        <div class="flex flex-wrap gap-2">
            <PageActionButton :action="connectMachine" is-primary />
            <PageActionButton :action="connectHosting" />
        </div>
        <p v-if="browserWarning" class="mt-2 text-text-3">{{ browserWarning }}</p>
        <MachineLines :lines="lines" :actions="[connectMachine, connectHosting]" />
        <p v-for="notice in removed" :key="notice" class="text-tone-warn">{{ notice }}</p>
        <p v-if="oldPaths" class="text-text-3">{{ oldPaths }}</p>
        <p v-if="machines.length === 0" class="text-text-3">{{ translate("machines.frontend.empty") }}</p>
        <ul v-else class="m-0 list-none p-0">
            <li v-for="row in rows" :key="row.machine.id" class="grid gap-1 border-b border-line py-3">
                <div class="flex items-center gap-3">
                    <Link
                        v-if="row.machine.href"
                        :href="row.machine.href"
                        class="min-w-0 flex-1 truncate font-medium"
                    >
                        {{ row.machine.name }}
                    </Link>
                    <span v-else class="min-w-0 flex-1 truncate font-medium">{{ row.machine.name }}</span>
                    <Menu :label="translate('machines.frontend.actions')">
                        <PageActionMenuItem :action="row.machine.remove" />
                    </Menu>
                </div>
                <div v-if="row.presence?.runsProcesses" class="flex flex-wrap items-center gap-2">
                    <span class="text-small text-text-3">{{ translate("machines.frontend.runs_processes") }}</span>
                    <MachineStatus :status="row.presence.runsProcesses" />
                </div>
                <div v-if="row.presence?.hostsAgents" class="flex flex-wrap items-center gap-2">
                    <span class="text-small text-text-3">{{ translate("machines.frontend.hosts_agents") }}</span>
                    <MachineStatus :status="row.presence.hostsAgents" />
                </div>
                <p v-if="row.presence?.updateNotice" class="text-tone-warn">{{ row.presence.updateNotice }}</p>
                <p v-if="row.room?.line" class="text-text-3">{{ row.room.line }}</p>
            </li>
        </ul>
    </div>
</template>
