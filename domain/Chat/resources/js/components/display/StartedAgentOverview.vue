<script setup lang="ts">
import { computed, ref } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import FoldedText from "@components/text/FoldedText.vue";
import RichText from "@components/text/RichText.vue";
import StartedAgentLogLine from "@domain/chat/components/list/StartedAgentLogLine.vue";
import { translate } from "@shared/translate";
import type { StartedAgentOverviewData } from "@generated/types/chat";
import StartedAgentActivity from "./StartedAgentActivity.vue";
import StartedAgentMore from "./StartedAgentMore.vue";
import StartedAgentRecords from "./StartedAgentRecords.vue";

/**
 * A child at a glance: its report, its tasks, the newest it wrote in their logs or else the newest it did, and the
 * brief it was given. What it does not have is left out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    overview: StartedAgentOverviewData;
}>();

const NEWEST = 3;

// ----------[ State ]----------

const isWholeLog = ref(false);

// ----------[ Computed ]----------

const log = computed(() => (isWholeLog.value ? props.overview.log : props.overview.log.slice(0, NEWEST)));
const olderCount = computed(() => Math.max(0, props.overview.log.length - NEWEST));

const isEmpty = computed(
    () =>
        !props.overview.reportHtml &&
        !props.overview.work &&
        props.overview.records.length === 0 &&
        log.value.length === 0 &&
        props.overview.activity.length === 0,
);
</script>

<template>
    <div class="flex flex-col gap-6.5 pt-4.5 pb-7" data-started-agent-overview>
        <template v-if="overview.reportHtml">
            <TitledSection
                :title="translate('chat.frontend.display.started_agent_overview.report')"
                :level="3"
                compact
                is-inset
                data-started-agent-report
            >
                <RichText class="px-6 text-body" :html="overview.reportHtml" />
            </TitledSection>
        </template>
        <template v-if="overview.records.length > 0"><StartedAgentRecords :records="overview.records" /></template>
        <template v-if="log.length > 0">
            <TitledSection
                :title="translate('chat.frontend.display.started_agent_overview.log')"
                :level="3"
                compact
                is-inset
            >
                <ol class="grid gap-3 px-6">
                    <template v-for="line in log" :key="line.key"><StartedAgentLogLine :line="line" /></template>
                </ol>
                <template v-if="olderCount > 0">
                    <StartedAgentMore
                        v-model="isWholeLog"
                        class="mx-6"
                        :label="
                            translate('chat.frontend.display.started_agent_overview.show_older', { number: olderCount })
                        "
                    />
                </template>
            </TitledSection>
        </template>
        <template v-if="overview.activity.length > 0">
            <TitledSection
                :title="translate('chat.frontend.display.started_agent_overview.activity')"
                :level="3"
                compact
                is-inset
            >
                <StartedAgentActivity class="border-t border-line" :activity="overview.activity" />
            </TitledSection>
        </template>
        <template v-if="overview.work">
            <TitledSection
                :title="translate('chat.frontend.display.started_agent_overview.brief')"
                :level="3"
                compact
                is-inset
            >
                <FoldedText class="px-6" :text="overview.work" />
            </TitledSection>
        </template>
        <template v-if="isEmpty">
            <EmptyState density="panel" :title="translate('chat.frontend.reader.started_agent_reader.no_activity')" />
        </template>
    </div>
</template>
