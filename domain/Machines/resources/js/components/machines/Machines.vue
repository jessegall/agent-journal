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

const props =
    defineProps<
        Pick<
            MachinesPage,
            | "machines"
            | "presences"
            | "rooms"
            | "serviceNotice"
            | "lines"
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
        <template v-if="serviceNotice">
            <Link :href="serviceNotice.href" class="mb-3 block text-tone-warn">
                {{ serviceNotice.text }}
            </Link>
        </template>
        <div class="flex flex-wrap gap-2">
            <PageActionButton :action="connectMachine" is-primary />
            <PageActionButton :action="connectHosting" />
        </div>
        <template v-if="browserWarning">
            <p class="mt-2 text-text-3">{{ browserWarning }}</p>
        </template>
        <MachineLines :lines="lines" :actions="[connectMachine, connectHosting]" />
        <template v-for="notice in removed" :key="notice">
            <p class="text-tone-warn">{{ notice }}</p>
        </template>
        <template v-if="machines.length === 0">
            <p class="mt-3 text-text-3">{{ translate("machines.frontend.empty") }}</p>
        </template>
        <template v-else>
            <ul class="m-0 list-none p-0">
                <template v-for="row in rows" :key="row.machine.id">
                    <li class="grid gap-1 border-b border-line py-3">
                        <div class="flex items-center gap-3">
                            <template v-if="row.machine.href">
                                <Link :href="row.machine.href" class="min-w-0 flex-1 truncate font-medium">
                                    {{ row.machine.name }}
                                </Link>
                            </template>
                            <template v-else>
                                <span class="min-w-0 flex-1 truncate font-medium">{{ row.machine.name }}</span>
                            </template>
                            <Menu :label="translate('machines.frontend.actions')">
                                <PageActionMenuItem :action="row.machine.remove" />
                            </Menu>
                        </div>
                        <template v-if="row.presence?.runsProcesses">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-small text-text-3">
                                    {{ translate("machines.frontend.runs_processes") }}
                                </span>
                                <MachineStatus :status="row.presence.runsProcesses" />
                            </div>
                        </template>
                        <template v-if="row.presence?.hostsAgents">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-small text-text-3">
                                    {{ translate("machines.frontend.hosts_agents") }}
                                </span>
                                <MachineStatus :status="row.presence.hostsAgents" />
                            </div>
                        </template>
                        <template v-if="row.presence?.updateNotice">
                            <p class="text-tone-warn">{{ row.presence.updateNotice }}</p>
                        </template>
                        <template v-if="row.room?.line">
                            <p class="text-text-3">{{ row.room.line }}</p>
                        </template>
                    </li>
                </template>
            </ul>
        </template>
    </div>
</template>
