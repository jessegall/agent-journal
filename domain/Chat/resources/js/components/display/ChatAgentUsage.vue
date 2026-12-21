<script setup lang="ts">
import UsageLimits from "@components/feedback/UsageLimits.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import { translate } from "@shared/translate";
import type { AccountLimitsData, UsageData } from "@generated/types/core";

/**
 * How full the context of a chat's agent is, and how much of its account's subscription is used.
 */

// ----------[ Setup ]----------

defineProps<{
    context: UsageData | null;
    accountLimits: AccountLimitsData | null;
}>();
</script>

<template>
    <div class="grid gap-2.5 border-b border-line px-3 py-2.5" data-agent-usage>
        <p class="text-small text-text-3">{{ translate("chat.frontend.agent_menu.context_and_usage") }}</p>
        <template v-if="context">
            <UsageBar v-bind="context" small data-agent-context />
        </template>
        <template v-if="accountLimits">
            <UsageLimits :usage="accountLimits" small />
        </template>
    </div>
</template>
