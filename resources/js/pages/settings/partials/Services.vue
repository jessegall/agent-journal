<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import NoteBox from "@components/feedback/NoteBox.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { TabItem } from "@components/display/tabs";
import { clockTime } from "@shared/format";
import type { ServiceLogData, ServicesData } from "@/generated/types/core";
import { computed, ref } from "vue";
import ServicesAgentList from "./ServicesAgentList.vue";
import ServicesEngineList from "./ServicesEngineList.vue";

/**
 * The Services section: the journal's own services and the agent containers in two tabs, kept up to date every few
 * seconds; a row opens its container's log in the panel beside the section.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    services: ServicesData;
    serviceLog?: ServiceLogData;
}>();

defineOptions({
    inheritAttrs: false,
});

const POLL_INTERVAL = 10000;

// ----------[ State ]----------

const tab = ref(firstTab());

// ----------[ Computed ]----------

const tabs = computed<TabItem[]>(() => [
    { key: "engine", label: props.services.labels.engineTab, count: props.services.engine.length },
    { key: "agents", label: props.services.labels.agentsTab, count: props.services.agents.length },
]);

const reportedText = computed(() => {
    const reportedAt = props.services.reportedAt;

    return reportedAt === null ? "" : `${props.services.labels.reported} ${clockTime(reportedAt)}`;
});

const chosenName = computed(() => props.serviceLog?.container ?? null);

// ----------[ Lifecycle ]----------

usePoll(POLL_INTERVAL, { only: ["services"] }, { background: "pause" });

// ----------[ Methods ]----------

function firstTab(): string {
    const container = props.serviceLog?.container;
    const isAgentLog = props.services.agents.some((item) => item.container === container);

    return isAgentLog ? "agents" : "engine";
}
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-services>
        <Tabs v-model="tab" :tabs="tabs" :label="services.labels.engineTab" variant="inline" :has-panels="false">
            <template #end>
                <span class="ml-auto self-center text-badge text-text-3 tabular-nums">{{ reportedText }}</span>
            </template>
        </Tabs>
        <template v-if="services.staleNotice">
            <div class="px-8 pt-3">
                <NoteBox role="status">{{ services.staleNotice }}</NoteBox>
            </div>
        </template>
        <SwitchCase :value="tab">
            <template #engine>
                <ServicesEngineList :items="services.engine" :labels="services.labels" :chosen="chosenName" />
            </template>
            <template #agents>
                <ServicesAgentList :items="services.agents" :labels="services.labels" :chosen="chosenName" />
            </template>
        </SwitchCase>
    </section>
</template>
