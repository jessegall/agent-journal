<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import type { MachineRightData, MachineStatusData } from "@generated/types/machines";
import { translate } from "@shared/translate";
import MachineStatus from "./MachineStatus.vue";

/**
 * One right of a machine: its state, its stop or the button that gives it.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    right: MachineRightData;
    status: MachineStatusData | null;
}>();
</script>

<template>
    <SettingsItem :title="title">
        <template #under>
            <template v-if="status"><MachineStatus :status="status" /></template>
            <template v-else>
                <p class="m-0 text-field text-text-3">{{ translate("machines.frontend.off") }}</p>
            </template>
            <template v-if="$slots.default">
                <div class="mt-1.5 flex flex-col gap-1.5 text-field text-text-3"><slot /></div>
            </template>
        </template>
        <template v-if="right.connect"><PageActionButton :action="right.connect" /></template>
        <template v-if="right.stop"><PageActionButton :action="right.stop" is-outlined /></template>
    </SettingsItem>
</template>
