<script setup lang="ts">
import { computed } from "vue";
import { usePoll } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import type { MachinesPage } from "@generated/types/terminals";
import { isAsked } from "@shared/askedActions";
import { translate } from "@shared/translate";
import MachineLimit from "./MachineLimit.vue";

// ----------[ Setup ]----------

const props = defineProps<Pick<MachinesPage, "machines" | "line" | "connectMachine">>();

const PRESENCE_INTERVAL = 10_000;

// ----------[ Computed ]----------

/** Whether the press for a line is on its way: the terminal waits with a spinner until the answer brings the line. */
const isWaiting = computed(() => isAsked(props.connectMachine));

// ----------[ Lifecycle ]----------

usePoll(PRESENCE_INTERVAL, { only: ["machines", "line"] }, { background: "pause" });
</script>

<template>
    <div class="px-settings pt-5.5 pb-8" data-machines>
        <PageActionButton :action="connectMachine" is-primary />
        <div v-if="isWaiting || line" class="mt-3 mb-2 flex flex-col gap-2" data-machine-line>
            <template v-if="isWaiting">
                <p class="text-text-3">{{ translate("terminals.frontend.machines.paste") }}</p>
                <TerminalCommand pending />
            </template>
            <template v-else-if="line">
                <template v-if="line.command">
                    <p class="text-text-3">{{ translate("terminals.frontend.machines.paste") }}</p>
                    <TerminalCommand :command="line.command" />
                </template>
                <p v-else class="text-text-3">{{ line.notice }}</p>
            </template>
        </div>
        <p v-if="machines.length === 0" class="text-text-3">{{ translate("terminals.frontend.machines.empty") }}</p>
        <ul v-else class="m-0 list-none p-0">
            <li v-for="machine in machines" :key="machine.id" class="grid gap-2 border-b border-line py-3">
                <div class="flex items-center gap-3">
                    <span class="min-w-0 flex-1 truncate font-medium">{{ machine.name }}</span>
                    <span class="text-text-3">{{ machine.status }}</span>
                    <Menu :label="translate('terminals.frontend.machines.actions')">
                        <PageActionMenuItem :action="machine.remove" />
                    </Menu>
                </div>
                <p class="text-text-3">{{ machine.roomLine }}</p>
                <MachineLimit :machine="machine" />
            </li>
        </ul>
    </div>
</template>
