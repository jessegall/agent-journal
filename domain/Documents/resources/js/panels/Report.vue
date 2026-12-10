<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import CopyButton from "@components/button/CopyButton.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import { dateTime } from "@shared/format";
import { usePanelRecord } from "../composables/usePanelRecord";
import PanelRecordBody from "../components/display/PanelRecordBody.vue";
import { isReportPanelData } from "../panelData";
import { report as reportRoute } from "@generated/routes/documents";
import { reportPanel } from "@generated/routes/documents";

/**
 * A report in a side panel, such as the update report Home opens: its title, number and filing time, Copy link, its
 * Documents page and Close, and its text.
 */
const props = defineProps<{ recordKey: string }>();
const emit = defineEmits<{ close: [] }>();

const { shown, status, retry } = usePanelRecord(
    (recordKey) => reportPanel({ recordKey }).url,
    () => props.recordKey,
    isReportPanelData,
);

function addressOf(number: string): string {
    return new URL(reportRoute.url(number), window.location.origin).toString();
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-report-panel="recordKey">
        <SidePanelHeader
            icon="report"
            :title="shown?.title ?? 'Report'"
            :subline="shown ? `Report ${shown.number} · ${dateTime(shown.filedAt)}` : undefined"
            @close="emit('close')"
        >
            <template #actions>
                <template v-if="shown">
                    <CopyButton
                        :text="addressOf(shown.number)"
                        :label="`Copy a link to report ${shown.number}`"
                        caption="Copy link"
                    />
                    <Link
                        :href="reportRoute(shown.number)"
                        class="rounded-field px-1.5 py-1 text-small text-text-2 hover:bg-hover"
                        :aria-label="`Open report ${shown.number} on the Documents page`"
                        >Documents</Link
                    >
                </template>
            </template>
        </SidePanelHeader>
        <PanelRecordBody :status="status" :body-html="shown?.bodyHtml" noun="report" @retry="retry" />
    </div>
</template>
