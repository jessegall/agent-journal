<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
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
    <section class="flex flex-col items-start gap-2 border-b border-line py-3">
        <div class="flex w-full flex-wrap items-center gap-2">
            <h3 class="m-0 flex-1 font-medium">{{ title }}</h3>
            <PageActionButton v-if="right.connect" :action="right.connect" />
            <PageActionButton v-if="right.stop" :action="right.stop" is-outlined />
        </div>
        <MachineStatus v-if="status" :status="status" />
        <p v-else class="text-small text-text-3">{{ translate("machines.frontend.off") }}</p>
        <slot />
    </section>
</template>
