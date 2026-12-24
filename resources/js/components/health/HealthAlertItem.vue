<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import HealthMark from "@components/health/HealthMark.vue";
import { span } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { HealthAlertItemData, HealthStatus } from "@/generated/types/core";

/**
 * One alert in the list under the red bar: what went wrong, its cause, how long it lasts, and its value, as a link to
 * all that is known of it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    alert: HealthAlertItemData;
    state: HealthStatus;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const line = computed(() => {
    const lasted = props.alert.since === null ? null : span(props.alert.since, now.value);

    return [props.alert.cause, lasted].filter(Boolean).join(" · ");
});
</script>

<template>
    <Link
        :href="alert.href"
        preserve-scroll
        class="grid min-h-11.5 w-full grid-cols-[16px_minmax(0,1fr)_auto_12px] items-center gap-x-2.5 py-1.25 pr-3.5 pl-4 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:min-h-13"
        data-health-alert
    >
        <HealthMark :state="state" />
        <span class="min-w-0">
            <span class="block truncate text-body font-medium text-text">{{ alert.title }}</span>
            <span class="block truncate text-small text-text-3">{{ line }}</span>
        </span>
        <span class="text-small text-text tabular-nums">{{ alert.value }}</span>
        <Icon name="chevron" :size="12" class="text-text-4" />
    </Link>
</template>
