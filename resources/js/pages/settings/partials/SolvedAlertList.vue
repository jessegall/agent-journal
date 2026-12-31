<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import SettingsBand from "@components/settings/SettingsBand.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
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
    <SettingsSection :title="translate('core.frontend.pages.settings.health.solved')">
        <ul role="list" class="m-0 list-none p-0">
            <template v-for="alert in alerts" :key="alert.id">
                <SettingsBand
                    as="li"
                    class="grid h-8 grid-cols-[16px_minmax(0,1fr)_auto_64px] items-center gap-x-2.5 text-small text-text-3 tabular-nums"
                    data-health-solved-item
                >
                    <Icon name="tick" :size="14" class="text-tone-good" />
                    <span class="truncate text-text-2">{{ alert.title }}</span>
                    <span>{{ dayTime(alert.endedAt, now) }}</span>
                    <span class="text-right">{{ span(alert.startedAt, alert.endedAt) }}</span>
                </SettingsBand>
            </template>
        </ul>
    </SettingsSection>
</template>
