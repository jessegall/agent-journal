<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { provideRecordQuery } from "@shared/useRecordQuery";
import { share, shareTab } from "@generated/routes/sharing";
import type { SharePage } from "@shared/CoreTypes";
import AuditSection from "./partials/AuditSection.vue";
import RuntimeSection from "./partials/RuntimeSection.vue";
import ShareControls from "./partials/ShareControls.vue";
import ShareDetails from "./partials/ShareDetails.vue";

/**
 * One share or proposal: its number, state and record type, what the viewer may do with it, how its tunnel runs, and
 * its Share and Audit tabs, each read when it is chosen.
 */
const props = defineProps<{
    isProposal: SharePage["isProposal"];
    number: SharePage["number"];
    status: SharePage["status"];
    recordType: SharePage["recordType"];
    shareId: SharePage["shareId"];
    tab: SharePage["tab"];
    controls: NonNullable<SharePage["controls"]>;
    runtime: NonNullable<SharePage["runtime"]>;
    details?: SharePage["details"];
    audit?: SharePage["audit"];
}>();
const title = `${props.isProposal ? "Proposal" : "Share"} ${props.number}`;
const chosen = ref(props.tab);
provideRecordQuery(["audit"]);


const TABS = [
    { key: "share", label: "Share" },
    { key: "audit", label: "Audit" },
];

/** Each tab has its own address: the first is the share's own, the others follow it. */
function choose(tab: string): void {
    chosen.value = tab;
    const address = tab === TABS[0].key ? share(props.shareId).url : shareTab({ share: props.shareId, tab }).url;

    router.visit(address, { only: ["tab", "details", "audit"], preserveState: true, preserveScroll: true });
}
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region data-share>
        <PageHeader :title="title">
            <template #actions><StateBadge :label="status" tone="quiet" /></template>
        </PageHeader>
        <div class="flex flex-col gap-4 px-4 pb-4">
            <p class="text-text-2">A share of a {{ recordType }}.</p>
            <ShareControls v-bind="controls" />
            <RuntimeSection v-bind="runtime" />
            <Tabs :model-value="chosen" :tabs="TABS" label="Share" @update:model-value="choose">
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
