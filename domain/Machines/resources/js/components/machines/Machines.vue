<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { MachinesPage } from "@generated/types/machines";
import { translate } from "@shared/translate";
import MachineItem from "./MachineItem.vue";
import MachineLines from "./MachineLines.vue";

/**
 * The machines of the user: the buttons that connect one with the command that waits, and each machine with how it is.
 */

// ----------[ Types ]----------

type MachineParts = Pick<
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
>;

// ----------[ Setup ]----------

const props = defineProps<MachineParts>();

defineOptions({
    inheritAttrs: false,
});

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
    <div data-machines>
        <template v-if="serviceNotice">
            <SettingsItem :title="serviceNotice.text" :href="serviceNotice.href">
                <template #lead><Icon name="warning" :size="16" class="text-tone-warn" /></template>
            </SettingsItem>
        </template>
        <SettingsContent>
            <div class="flex flex-wrap gap-2">
                <PageActionButton :action="connectMachine" is-primary />
                <PageActionButton :action="connectHosting" />
            </div>
            <template v-if="browserWarning">
                <p class="mt-2 mb-0 text-field text-text-3">{{ browserWarning }}</p>
            </template>
        </SettingsContent>
        <MachineLines :lines="lines" :actions="[connectMachine, connectHosting]" />
        <template v-for="notice in removed" :key="notice">
            <SettingsItem :title="notice">
                <template #lead><Icon name="warning" :size="16" class="text-tone-warn" /></template>
            </SettingsItem>
        </template>
        <template v-if="machines.length === 0">
            <SettingsEmpty :title="translate('machines.frontend.empty')" />
        </template>
        <template v-for="row in rows" :key="row.machine.id">
            <MachineItem :machine="row.machine" :presence="row.presence" :room="row.room" />
        </template>
    </div>
</template>
