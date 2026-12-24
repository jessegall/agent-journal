<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import HealthAlertItem from "@components/health/HealthAlertItem.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import { translate } from "@shared/translate";
import type { HealthSummaryData } from "@/generated/types/core";

/**
 * Every alert on the journal's health under its heading, what is near its limit below them, and a link to the page with
 * all measures.
 */

// ----------[ Setup ]----------

defineProps<{
    health: HealthSummaryData;
}>();

const isOpen = defineModel<boolean>("isOpen", { required: true });
</script>

<template>
    <div class="flex max-h-[70dvh] flex-col" data-health-alert-list>
        <PanelHeader :title="translate('core.frontend.shell.health.alerts')" @close="isOpen = false" />
        <div class="min-h-0 flex-1 overflow-y-auto" @click="isOpen = false">
            <template v-for="alert in health.alerts" :key="alert.measure">
                <HealthAlertItem :alert="alert" state="over" />
            </template>
            <template v-if="health.near.length > 0">
                <GroupLabel class="border-t border-line px-4 pt-2.5 pb-1">
                    {{ translate("core.frontend.shell.health.near_limit") }}
                </GroupLabel>
                <template v-for="alert in health.near" :key="alert.measure">
                    <HealthAlertItem :alert="alert" state="near" />
                </template>
            </template>
        </div>
        <Link
            :href="health.href"
            class="border-t border-line px-4 py-2.5 text-small text-text-2 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:py-3.5"
            data-health-see-all
            @click="isOpen = false"
        >
            {{ translate("core.frontend.shell.health.see_all") }}
        </Link>
    </div>
</template>
