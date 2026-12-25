<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import { usePluginSend } from "../../composables/pluginSend";

/**
 * Has the dashboard made again, as only its icon where there is little room; it waits while a new one is on its way.
 */

// ----------[ Setup ]----------

defineProps<{
    href: string;
    isBusy?: boolean;
    isIcon?: boolean;
    label?: string;
}>();

// ----------[ Composables ]----------

const send = usePluginSend();
</script>

<template>
    <template v-if="isIcon">
        <IconButton
            icon="refresh"
            size="lg"
            :label="translate('plugins.frontend.dashboard.refresh')"
            :busy="isBusy"
            data-dashboard-refresh
            @click="send(href)"
        />
    </template>
    <template v-else>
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
</template>
