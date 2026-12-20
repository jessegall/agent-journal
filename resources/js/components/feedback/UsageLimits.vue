<script setup lang="ts">
import { computed } from "vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import { isLongAgo, spanWords } from "@shared/usageTime";
import { useNow } from "@shared/useNow";
import { translate } from "@shared/translate";
import type { AccountLimitsData } from "@/generated/types/core";

/**
 * The limits of an account's subscription, a bar for each, and when they were last reported once that is over an hour ago.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        usage: AccountLimitsData;
        small?: boolean;
    }>(),
    {
        small: false,
    },
);

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const note = computed(() => {
    const reportedAt = new Date(props.usage.reportedAt);

    if (!isLongAgo(reportedAt, now.value)) return "";

    const time = spanWords(now.value.getTime() - reportedAt.getTime());

    return translate("core.frontend.usage.last_report", { time });
});
</script>

<template>
    <div class="grid min-w-0" :class="small ? 'gap-2' : 'gap-3'" data-usage-limits>
        <template v-for="limit in usage.limits" :key="limit.label">
            <UsageBar v-bind="limit" :small="small" />
        </template>
        <template v-if="note">
            <p class="text-small text-text-3" data-last-report>{{ note }}</p>
        </template>
    </div>
</template>
