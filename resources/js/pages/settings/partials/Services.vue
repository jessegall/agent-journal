<script setup lang="ts">
import { router, usePoll } from "@inertiajs/vue3";
import NoteBox from "@components/feedback/NoteBox.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { TabItem } from "@components/display/tabs";
import { clockTime } from "@shared/format";
import type { ServiceLogData, ServicesData } from "@/generated/types/core";
import { computed, ref, watch } from "vue";
import ServiceLogPanel from "./ServiceLogPanel.vue";
import ServicesAgentList from "./ServicesAgentList.vue";
import ServicesEngineList from "./ServicesEngineList.vue";

/**
 * The Services section: the journal's own services and the agent containers in two tabs, each opening its log beside
 * the list, kept up to date every few seconds.
 */

// ----------[ Types ]----------

interface ChosenContainer {
    container: string;
    isAgent: boolean;
}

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

const tab = ref("engine");
const chosen = ref<ChosenContainer | null>(null);

// ----------[ Computed ]----------

const tabs = computed<TabItem[]>(() => [
    { key: "engine", label: props.services.labels.engineTab, count: props.services.engine.length },
    { key: "agents", label: props.services.labels.agentsTab, count: props.services.agents.length },
]);

const reportedText = computed(() => {
    const reportedAt = props.services.reportedAt;

    return reportedAt === null ? "" : `${props.services.labels.reported} ${clockTime(reportedAt)}`;
});

const chosenName = computed(() => chosen.value?.container ?? null);

const openLog = computed(() => {
    const isOpen = props.serviceLog !== undefined && props.serviceLog.container === chosenName.value;

    return isOpen ? props.serviceLog : undefined;
});

// ----------[ Watchers ]----------

watch(() => props.services, readLog);
watch(tab, closeLog);

// ----------[ Lifecycle ]----------

usePoll(POLL_INTERVAL, { only: ["services"] }, { background: "pause" });

// ----------[ Methods ]----------

function readLog(): void {
    if (chosen.value === null) {
        return;
    }

    router.reload({
        only: ["serviceLog"],
        data: { container: chosen.value.container, agent: chosen.value.isAgent },
        preserveErrors: true,
    });
}

function openEngine(container: string): void {
    chosen.value = { container, isAgent: false };
    readLog();
}

function openAgent(container: string): void {
    chosen.value = { container, isAgent: true };
    readLog();
}

function closeLog(): void {
    chosen.value = null;
}
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-services>
        <div class="flex items-center justify-between gap-4 border-b border-line px-5.5">
            <Tabs v-model="tab" :tabs="tabs" :label="services.labels.engineTab" variant="inline" :has-panels="false" />
            <span class="text-badge text-text-3 tabular-nums">{{ reportedText }}</span>
        </div>
        <div class="flex min-h-0 flex-1">
            <div class="min-w-0 flex-1 overflow-auto px-2.5">
                <template v-if="services.staleNotice">
                    <div class="px-3 pt-3">
                        <NoteBox role="status">{{ services.staleNotice }}</NoteBox>
                    </div>
                </template>
                <SwitchCase :value="tab">
                    <template #engine>
                        <ServicesEngineList
                            :items="services.engine"
                            :labels="services.labels"
                            :chosen="chosenName"
                            @pick="openEngine"
                        />
                    </template>
                    <template #agents>
                        <ServicesAgentList
                            :items="services.agents"
                            :labels="services.labels"
                            :chosen="chosenName"
                            @pick="openAgent"
                        />
                    </template>
                </SwitchCase>
            </div>
            <template v-if="openLog">
                <ServiceLogPanel :log="openLog" :labels="services.labels" @close="closeLog" />
            </template>
        </div>
    </section>
</template>
