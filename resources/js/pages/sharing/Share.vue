<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { ShareAuditPage, ShareDetailsPage, SharePageTargetData } from "@shared/CoreTypes";
import AuditSection from "./partials/AuditSection.vue";
import RuntimeSection from "./partials/RuntimeSection.vue";
import ShareControls from "./partials/ShareControls.vue";
import ShareDetails from "./partials/ShareDetails.vue";

/**
 * One share or proposal: its number, state and record type, what the viewer may do with it, how its tunnel runs, and
 * its Share and Audit tabs, each a page of its own at its own address.
 */
const props = defineProps<{
    target: SharePageTargetData;
    tab: string;
    controls: ShareDetailsPage["controls"];
    runtime: ShareDetailsPage["runtime"];
    details?: ShareDetailsPage["details"];
    audit?: ShareAuditPage["audit"];
}>();
const title = computed(() => `${props.target.isProposal ? "Proposal" : "Share"} ${props.target.number}`);
const chosen = ref(props.tab);
provideRecordQuery(["audit"]);

watch(
    () => props.tab,
    (tab) => (chosen.value = tab),
);

watch(chosen, (key) => {
    const tab = props.target.tabs.find((candidate) => candidate.key === key);

    if (key !== props.tab && tab !== undefined) router.visit(tab.href, { preserveState: true, preserveScroll: true });
});
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region data-share>
        <PageHeader :title="title">
            <template #actions><StateBadge :label="target.status" tone="quiet" /></template>
        </PageHeader>
        <div class="flex flex-col gap-4 px-4 pb-4">
            <p class="text-text-2">A share of a {{ target.recordType }}.</p>
            <ShareControls v-bind="controls" />
            <RuntimeSection v-bind="runtime" />
            <Tabs v-model="chosen" :tabs="target.tabs" label="Share">
                <template #share
                    ><template v-if="details"><ShareDetails :details="details" /></template
                ></template>
                <template #audit
                    ><template v-if="audit"><AuditSection v-bind="audit" /></template
                ></template>
            </Tabs>
        </div>
    </div>
</template>
