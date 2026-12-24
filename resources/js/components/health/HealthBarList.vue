<script setup lang="ts">
import { computed, ref } from "vue";
import HealthAlertList from "@components/health/HealthAlertList.vue";
import HealthBarButton from "@components/button/HealthBarButton.vue";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import type { HealthSummaryData } from "@/generated/types/core";

/**
 * The button on the red bar that says how many more alerts there are, and opens all of them in a list.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    health: HealthSummaryData;
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const moreCount = computed(() => props.health.alerts.length - 1);
</script>

<template>
    <Popover
        v-model:open="isOpen"
        :label="translate('core.frontend.shell.health.alerts')"
        align="right"
        :width="400"
        sheet-on-phone
    >
        <template #trigger="{ toggle }">
            <HealthBarButton aria-haspopup="dialog" :aria-expanded="isOpen" data-health-more @click="toggle">
                {{ translate("core.frontend.shell.health.more", { count: moreCount }) }}
                <Icon name="chevron-down" :size="12" />
            </HealthBarButton>
        </template>
        <HealthAlertList v-model:is-open="isOpen" :health="health" />
    </Popover>
</template>
