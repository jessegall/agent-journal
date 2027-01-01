<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import { translate } from "@shared/translate";
import type { StorageData } from "@/generated/types/core";

/**
 * Shows total storage, clearable cache against its limit, and the size of each kind.
 */

// ----------[ Setup ]----------

defineProps<{
    storage: StorageData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SettingsSection :title="translate('core.frontend.pages.settings.storage.title')" data-storage>
        <SettingsItem :title="translate('core.frontend.pages.settings.storage.total')" :line="storage.warning">
            <span>{{ storage.total }}</span>
        </SettingsItem>
        <SettingsItem :title="translate('core.frontend.pages.settings.storage.cache')">
            <span>{{ storage.cache }}</span>
        </SettingsItem>
        <template v-for="row in storage.rows" :key="row.kind">
            <SettingsItem :title="row.label" :line="row.size" :href="row.href">
                <PageActionButton v-if="row.clear" :action="row.clear" is-outlined />
            </SettingsItem>
        </template>
        <SettingsEmpty
            v-if="storage.rows.length === 0"
            :title="translate('core.frontend.pages.settings.storage.empty')"
        />
    </SettingsSection>
</template>
