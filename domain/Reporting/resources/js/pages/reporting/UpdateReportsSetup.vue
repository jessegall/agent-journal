<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import BoxedList from "@components/list/BoxedList.vue";
import ResourceItem from "@components/list/ResourceItem.vue";
import Select from "@components/form/Select.vue";
import Toggle from "@components/form/Toggle.vue";
import { finishSetup as finish, saveSettings, switchSettingsGroup } from "@shared/setupRoutes";
import type { UpdateReportsSetupPage } from "@generated/types/reporting";

/**
 * The update reports setup: what the reporter does, a switch that turns it on or off, how often it reports while it is
 * on, and the button that finishes.
 */
const props = defineProps<UpdateReportsSetupPage>();

const shownItems = computed(() => (props.reporter.isOn ? [props.switchItem, props.intervalItem] : [props.switchItem]));

function switchReporter(isOn: boolean): void {
    const switchValues = {
        owner: props.reporter.owner,
        group: props.reporter.group,
        revision: props.reporter.revision,
        enabled: isOn,
    };
    router.post(switchSettingsGroup().url, switchValues, { preserveScroll: true });
}

function chooseInterval(hours: number | null): void {
    const intervalValues = { owner: props.reporter.owner, revision: props.reporter.revision, interval_hours: hours };
    router.post(saveSettings().url, intervalValues, { preserveScroll: true });
}

function finishSetup(): void {
    router.post(finish(props.cursor.runId).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout" @act="finishSetup">
        <BoxedList :items="shownItems" :key-of="(item) => item.key" class="w-full" data-reporter-switch>
            <template #default="{ item }">
                <span class="flex items-center justify-between gap-3">
                    <ResourceItem :item="item" />
                    <template v-if="item.key === intervalItem.key">
                        <Select
                            :model-value="reporter.intervalHours ?? null"
                            :options="intervalOptions"
                            :aria-label="item.label"
                            data-reporter-interval
                            @update:model-value="chooseInterval"
                        />
                    </template>
                    <template v-else>
                        <Toggle :model-value="reporter.isOn" :label="item.label" @update:model-value="switchReporter" />
                    </template>
                </span>
            </template>
        </BoxedList>
    </SetupStepPageLayout>
</template>
