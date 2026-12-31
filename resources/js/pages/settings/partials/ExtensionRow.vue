<script setup lang="ts">
import IconTile from "@components/icon/IconTile.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import ExtensionButtons from "./ExtensionButtons.vue";
import DomainSwitchToggle from "./DomainSwitchToggle.vue";
import UpdateButton from "./UpdateButton.vue";
import type { ExtensionFetchData, ExtensionRowData } from "@/generated/types/core";

/**
 * One extension of the list: its name and where it stands, which open its page, then its menu and its switch, or the
 * buttons of its kept data.
 */

// ----------[ Setup ]----------

defineProps<{
    row: ExtensionRowData;
    extensionFetch: ExtensionFetchData | null;
}>();
</script>

<template>
    <SettingsItem :title="row.name" :line="row.line" :href="row.href" :is-quiet="row.isOff" data-extension-item>
        <template #lead><IconTile :icon="row.icon" :class="{ 'text-text-4': row.isOff }" /></template>
        <template v-if="row.update">
            <UpdateButton :update="row.update" :extension-fetch="extensionFetch" />
        </template>
        <template v-if="row.menu">
            <ItemMenuButton :mark="row.menu.mark" :subject="row.name" square />
        </template>
        <template v-if="row.switch">
            <DomainSwitchToggle :domain-switch="row.switch" />
        </template>
        <ExtensionButtons :actions="row.actions" reloads="extensions" ghosts-danger />
    </SettingsItem>
</template>
