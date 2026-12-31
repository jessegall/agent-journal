<script setup lang="ts">
import SeeExample from "@components/example/SeeExample.vue";
import ListPageEmpty from "@components/list/ListPageEmpty.vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type {
    ListDetailData,
    ListFiltersData,
    ListFrameData,
    ListResultsData,
    PageActionData,
} from "@generated/types/core";
import type { AutomationLandingData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import AutomationStart from "../../components/start/AutomationStart.vue";
import StartFreshButton from "../../components/start/StartFreshButton.vue";

/**
 * The automations: the shared list page, which the start of a new one fills while there is none.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    detail?: ListDetailData | null;
    pendingAction?: PageActionData | null;
    landing?: AutomationLandingData | null;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ListPageLayout v-bind="props" :page-props="{ ...$attrs }">
        <template #empty>
            <template v-if="landing">
                <div
                    class="mx-auto w-full max-w-200 px-10 pt-12 pb-8 @max-2xl:px-4 @max-2xl:pt-3 @max-2xl:pb-6"
                    data-automation-start-page
                >
                    <header class="mb-4 flex items-center justify-between gap-2">
                        <h2 class="m-0 text-reader font-semibold text-text">
                            {{ translate("automation.frontend.chat.new_title") }}
                        </h2>
                        <div class="flex items-center gap-2">
                            <template v-if="frame.exampleHref">
                                <SeeExample :href="frame.exampleHref" />
                            </template>
                            <StartFreshButton :start="landing.start" />
                        </div>
                    </header>
                    <AutomationStart :start="landing.start" />
                </div>
            </template>
            <template v-else>
                <ListPageEmpty :notice="frame.empty" />
            </template>
        </template>
    </ListPageLayout>
</template>
