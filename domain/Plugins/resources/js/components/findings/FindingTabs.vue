<script setup lang="ts">
import { ref, watch } from "vue";
import TabPanel from "@components/tabs/TabPanel.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { PluginRunReviewData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import FindingReview from "./FindingReview.vue";

/**
 * The findings of a check with its review by an agent in a tab beside them; only the findings while nobody asked for a
 * review. A new review opens its tab.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    review: PluginRunReviewData | null;
    pending: boolean;
}>();

const emit = defineEmits<{
    stop: [href: string];
}>();

const TABS = [
    { key: "findings", label: translate("plugins.frontend.findings.findings") },
    { key: "review", label: translate("plugins.frontend.run_review.review") },
];

// ----------[ State ]----------

const tab = ref("findings");

// ----------[ Watchers ]----------

watch(
    () => props.review?.id,
    () => (tab.value = "review"),
);
</script>

<template>
    <template v-if="review">
        <Tabs
            v-model="tab"
            variant="filters"
            class="flex-1 sm:[&>[role=tablist]]:px-6"
            :tabs="TABS"
            :label="translate('plugins.frontend.findings.view')"
        >
            <template #panels>
                <TabPanel value="findings" class="flex flex-1 flex-col pt-3 sm:pt-4"><slot /></TabPanel>
                <TabPanel value="review">
                    <FindingReview :review="review" :pending="pending" @stop="emit('stop', $event)" />
                </TabPanel>
            </template>
        </Tabs>
    </template>
    <template v-else><slot /></template>
</template>
