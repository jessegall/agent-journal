<script setup lang="ts">
import type { ChatAutomationData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import CheckReview from "../chat/CheckReview.vue";
import CheckOutcome from "./CheckOutcome.vue";
import PageSection from "./PageSection.vue";

/**
 * The command an automation waits for to fail, with how it went last.
 */

// ----------[ Setup ]----------

defineProps<{
    automation: ChatAutomationData;
}>();
</script>

<template>
    <PageSection :title="translate('automation.frontend.page.check')">
        <div class="grid max-w-160 gap-3 rounded-xl border border-border bg-raised px-3.5 py-3">
            <CheckReview :trigger="automation.trigger" :interval="null" />
            <template v-if="automation.check">
                <CheckOutcome :check="automation.check" />
            </template>
        </div>
    </PageSection>
</template>
