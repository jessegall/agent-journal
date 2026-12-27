<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import Menu from "@components/menu/Menu.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import type { MachinesPage } from "@generated/types/terminals";
import { translate } from "@shared/translate";
import MachineLimit from "./MachineLimit.vue";

// ----------[ Setup ]----------

defineProps<Pick<MachinesPage, "machines" | "connectMachine">>();

const PRESENCE_INTERVAL = 10_000;

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const line = computed(() => {
    const flashed = page.flash.machineLine;

    return typeof flashed === "string" ? flashed : null;
});

// ----------[ Lifecycle ]----------

usePoll(PRESENCE_INTERVAL, { only: ["machines"], preserveErrors: true }, { background: "pause" });
</script>

<template>
    <div class="px-settings pt-5.5 pb-8" data-machines>
        <PageActionButton :action="connectMachine" is-primary />
        <div v-if="line" class="mt-3 flex flex-col gap-2">
            <p class="text-text-3">{{ translate("terminals.frontend.machines.paste") }}</p>
            <TerminalCommand :command="line" />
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
                <p class="text-text-3">
                    {{ translate("terminals.frontend.machines.room", machine.room) }}
                </p>
                <MachineLimit :machine="machine" />
            </li>
        </ul>
    </div>
</template>
