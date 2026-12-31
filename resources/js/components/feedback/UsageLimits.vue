<script setup lang="ts">
import ReportAge from "@components/feedback/ReportAge.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import type { AccountLimitsData } from "@/generated/types/core";

/**
 * The limits of an account's subscription, a bar for each, and when they were last reported unless a place says that
 * itself.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        usage: AccountLimitsData;
        small?: boolean;
        hidesReportAge?: boolean;
    }>(),
    {
        small: false,
        hidesReportAge: false,
    },
);
</script>

<template>
    <div class="grid min-w-0" :class="small ? 'gap-2' : 'gap-3'" data-usage-limits>
        <template v-for="limit in usage.limits" :key="limit.label">
            <UsageBar v-bind="limit" :small="small" />
        </template>
        <template v-if="!hidesReportAge">
            <ReportAge :reported-at="usage.reportedAt" />
        </template>
    </div>
</template>
