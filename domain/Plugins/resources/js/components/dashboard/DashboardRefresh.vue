<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import { usePluginSend } from "../../composables/pluginSend";

/**
 * Has the dashboard made again; it waits while a new one is on its way.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
    isBusy?: boolean;
    label?: string;
}>();

// ----------[ Composables ]----------

const send = usePluginSend();
</script>

<template>
    <SecondaryButton
        size="touch"
        :pending="isBusy"
        :pending-label="translate('plugins.frontend.dashboard.refreshing')"
        data-dashboard-refresh
        @click="send(href)"
    >
        <template v-if="label">{{ label }}</template>
        <template v-else>
            <Icon name="refresh" :size="14" />
            {{ translate("plugins.frontend.dashboard.refresh") }}
        </template>
    </SecondaryButton>
</template>
