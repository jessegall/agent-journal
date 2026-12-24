<script setup lang="ts">
import PagesButton from "@components/layout/PagesButton.vue";
import PageBar from "@components/layout/PageBar.vue";
import type { AutomationStartData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import AutomationStart from "./AutomationStart.vue";
import StartFreshButton from "./StartFreshButton.vue";

/**
 * The start of a new automation beside the list, under a bar of its own.
 */

// ----------[ Setup ]----------

defineProps<{
    start: AutomationStartData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <section class="@container flex min-h-full flex-col" data-automation-landing>
        <PageBar class="gap-1 pr-2 pl-4">
            <PagesButton />
            <h2 class="m-0 flex-1 truncate text-empty font-semibold text-text">
                {{ translate("automation.frontend.chat.new_title") }}
            </h2>
            <StartFreshButton :start="start" />
        </PageBar>
        <AutomationStart :start="start" class="max-w-190 px-10 pt-6 pb-8 @max-2xl:px-4 @max-2xl:pt-3 @max-2xl:pb-6" />
    </section>
</template>
