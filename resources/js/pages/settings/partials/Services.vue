<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import LoadingBar from "@components/feedback/LoadingBar.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { TabItem } from "@components/display/tabs";
import { messageTime } from "@shared/format";
import type { AgentServicesData, ServiceLogData, ServicesData } from "@/generated/types/core";
import { computed, ref, watch } from "vue";
import ServicesAgentList from "./ServicesAgentList.vue";
import ServicesEngineList from "./ServicesEngineList.vue";

/**
 * The Services section: the journal's own services and the agent containers in two tabs, kept up to date every few
 * seconds; a row opens its container's log in the panel beside the section.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    services: ServicesData;
    agentServices?: AgentServicesData;
    serviceLog?: ServiceLogData;
}>();

defineOptions({
    inheritAttrs: false,
});

const POLL_INTERVAL = 10000;

// ----------[ State ]----------

const tab = ref("engine");

// ----------[ Computed ]----------

const tabs = computed<TabItem[]>(() => [
    { key: "engine", label: props.services.labels.engineTab, count: props.services.engine.length },
    { key: "agents", label: props.services.labels.agentsTab, count: props.agentServices?.items.length },
]);

const reportedText = computed(() => {
    const reportedAt = props.services.reportedAt;

    return reportedAt === null ? "" : `${props.services.labels.reported} ${messageTime(reportedAt, new Date())}`;
});

const chosenName = computed(() => props.serviceLog?.container ?? null);

const isAgentLog = computed(
    () => props.agentServices?.items.some((item) => item.container === chosenName.value) ?? false,
);

// ----------[ Watchers ]----------

watch(isAgentLog, showAgents, { immediate: true });

// ----------[ Lifecycle ]----------

usePoll(POLL_INTERVAL, { only: ["services", "agentServices", "serviceLog"] }, { background: "pause" });

// ----------[ Methods ]----------

function showAgents(isOpen: boolean): void {
    if (isOpen) {
        tab.value = "agents";
    }
}
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-services>
        <template v-if="services.staleNotice">
            <SettingsContent is-tight>
                <NoteBox role="status">{{ services.staleNotice }}</NoteBox>
            </SettingsContent>
        </template>
        <Tabs v-model="tab" :tabs="tabs" :label="services.labels.engineTab" fill>
            <template #end>
                <span class="ml-auto self-center text-badge text-text-3 tabular-nums">{{ reportedText }}</span>
            </template>
            <template #engine>
                <ServicesEngineList :items="services.engine" :labels="services.labels" :chosen="chosenName" />
            </template>
            <template #agents>
                <template v-if="agentServices">
                    <ServicesAgentList :agents="agentServices" :labels="services.labels" :chosen="chosenName" />
                </template>
                <template v-else>
                    <div class="relative h-0.5">
                        <LoadingBar is-loading />
                    </div>
                </template>
            </template>
        </Tabs>
    </section>
</template>
