<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { PluginRunPageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";

/**
 * What can be done with a check at the top of its page: stop it, check again, have an agent review it, and open its details
 * or its settings.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: PluginRunPageData;
    pending: boolean;
}>();

const emit = defineEmits<{
    send: [href: string];
    details: [];
}>();

// ----------[ Computed ]----------

const isShort = computed(() => props.run.outcome.isPartial || props.run.outcome.state === "failed");
</script>

<template>
    <template v-if="run.actions.cancelHref">
        <SecondaryButton :pending="pending" data-plugin-cancel @click="emit('send', run.actions.cancelHref)">
            {{ translate("core.frontend.words.cancel") }}
        </SecondaryButton>
    </template>
    <template v-if="run.actions.reviewHref">
        <SecondaryButton :pending="pending" data-plugin-review-start @click="emit('send', run.actions.reviewHref)">
            {{ translate("plugins.frontend.run_review.review") }}
        </SecondaryButton>
    </template>
    <template v-if="run.actions.retryHref">
        <component
            :is="isShort ? PrimaryButton : SecondaryButton"
            :pending="pending"
            class="max-sm:hidden"
            data-plugin-retry
            @click="emit('send', run.actions.retryHref)"
        >
            <Icon name="refresh" :size="13" />
            {{ translate("plugins.frontend.findings.check_again") }}
        </component>
        <IconButton
            icon="refresh"
            size="lg"
            class="sm:hidden"
            :label="translate('plugins.frontend.findings.check_again')"
            :busy="pending"
            @click="emit('send', run.actions.retryHref)"
        />
    </template>
    <Menu :label="translate('plugins.frontend.findings.actions')" data-finding-menu>
        <MenuItem @click="emit('details')">
            <template #leading><Icon name="info" :size="14" /></template>
            {{ translate("plugins.frontend.findings.details") }}
        </MenuItem>
        <template v-if="run.actions.projectHref">
            <MenuItem :href="run.actions.projectHref">
                <template #leading><Icon name="settings" :size="14" /></template>
                {{ translate("plugins.frontend.findings.settings") }}
            </MenuItem>
        </template>
    </Menu>
</template>
