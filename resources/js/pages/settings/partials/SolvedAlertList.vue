<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import { dayTime, span } from "@shared/format";
import { translate } from "@shared/translate";
import type { SolvedAlertData } from "@/generated/types/core";

/**
 * The alerts on the journal's health that are over, with when each ended and how long it lasted.
 */

// ----------[ Setup ]----------

defineProps<{
    alerts: SolvedAlertData[];
    now: Date;
}>();
</script>

<template>
    <h3 class="flex h-8 items-center border-b border-line px-8 pt-1 text-small text-text-3 max-[760px]:px-4">
        {{ translate("core.frontend.pages.settings.health.solved") }}
    </h3>
    <ul role="list">
        <template v-for="alert in alerts" :key="alert.id">
            <li
                class="grid h-8 grid-cols-[16px_minmax(0,1fr)_auto_64px] items-center gap-x-2.5 px-8 text-small text-text-3 tabular-nums max-[760px]:px-4"
                data-health-solved-item
            >
                <Icon name="tick" :size="14" class="text-tone-good" />
                <span class="truncate text-text-2">{{ alert.title }}</span>
                <span>{{ dayTime(alert.endedAt, now) }}</span>
                <span class="text-right">{{ span(alert.startedAt, alert.endedAt) }}</span>
            </li>
        </template>
    </ul>
</template>
