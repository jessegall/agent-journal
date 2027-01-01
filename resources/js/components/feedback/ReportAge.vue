<script setup lang="ts">
import { computed } from "vue";
import { isLongAgo, spanWords } from "@shared/usageTime";
import { useNow } from "@shared/useNow";
import { translate } from "@shared/translate";

/**
 * How long ago something was last reported, once that is over an hour.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reportedAt: string;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const note = computed(() => {
    const reportedAt = new Date(props.reportedAt);

    if (!isLongAgo(reportedAt, now.value)) return "";

    return translate("core.frontend.usage.last_report", {
        time: spanWords(now.value.getTime() - reportedAt.getTime()),
    });
});
</script>

<template>
    <span v-if="note" class="flex-none text-small text-text-3" data-last-report>{{ note }}</span>
</template>
