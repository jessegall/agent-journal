<script setup lang="ts">
import { computed, ref } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import FoldedText from "@components/text/FoldedText.vue";
import RichText from "@components/text/RichText.vue";
import SubagentLogLine from "../list/SubagentLogLine.vue";
import { translate } from "@shared/translate";
import type { ChatSubagentData } from "@generated/types/chat";
import SubagentActivity from "./SubagentActivity.vue";
import SubagentMore from "./SubagentMore.vue";
import SubagentRecords from "./SubagentRecords.vue";

/**
 * A subagent at a glance: its report, its tasks, the newest it wrote in their logs or else the newest it did, and the
 * brief it was given. What it does not have is left out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    subagent: ChatSubagentData;
}>();

const NEWEST = 3;

// ----------[ State ]----------

const isWholeLog = ref(false);

// ----------[ Computed ]----------

const log = computed(() => (isWholeLog.value ? props.subagent.log : props.subagent.log.slice(0, NEWEST)));
const olderCount = computed(() => Math.max(0, props.subagent.log.length - NEWEST));
const activity = computed(() => (props.subagent.log.length > 0 ? [] : props.subagent.activity.slice(0, NEWEST)));

const isEmpty = computed(
    () =>
        !props.subagent.reportHtml &&
        !props.subagent.work &&
        props.subagent.records.length === 0 &&
        log.value.length === 0 &&
        activity.value.length === 0,
);
</script>

<template>
    <div class="flex flex-col gap-6.5 pt-4.5 pb-7" data-subagent-overview>
        <template v-if="subagent.reportHtml">
            <TitledSection
                :title="translate('chat.frontend.display.subagent_overview.report')"
                :level="3"
                compact
                is-inset
                data-subagent-report
            >
                <RichText class="px-6 text-body" :html="subagent.reportHtml" />
            </TitledSection>
        </template>
        <template v-if="subagent.records.length > 0"><SubagentRecords :records="subagent.records" /></template>
        <template v-if="log.length > 0">
            <TitledSection
                :title="translate('chat.frontend.display.subagent_overview.log')"
                :level="3"
                compact
                is-inset
            >
                <ol class="grid gap-3 px-6">
                    <template v-for="line in log" :key="line.key"><SubagentLogLine :line="line" /></template>
                </ol>
                <template v-if="olderCount > 0">
                    <SubagentMore
                        v-model="isWholeLog"
                        class="mx-6"
                        :label="translate('chat.frontend.display.subagent_overview.show_older', { number: olderCount })"
                    />
                </template>
            </TitledSection>
        </template>
        <template v-if="activity.length > 0">
            <TitledSection
                :title="translate('chat.frontend.display.subagent_overview.activity')"
                :level="3"
                compact
                is-inset
            >
                <SubagentActivity class="border-t border-line" :activity="activity" />
            </TitledSection>
        </template>
        <template v-if="subagent.work">
            <TitledSection
                :title="translate('chat.frontend.display.subagent_overview.brief')"
                :level="3"
                compact
                is-inset
            >
                <FoldedText class="px-6" :text="subagent.work" />
            </TitledSection>
        </template>
        <template v-if="isEmpty">
            <EmptyState density="panel" :title="translate('chat.frontend.reader.subagent_reader.no_activity')" />
        </template>
    </div>
</template>
