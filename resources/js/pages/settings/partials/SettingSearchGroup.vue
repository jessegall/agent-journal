<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import DomainSwitchItem from "./DomainSwitchItem.vue";
import SettingControl from "./SettingControl.vue";
import type { SettingSearchGroup } from "./settingSearch";

/**
 * One section the search found: its name, whether it is the journal's own or a domain, Open section, and its matching
 * items, the domain's own first when the section's name matched.
 */

// ----------[ Setup ]----------

defineProps<{
    group: SettingSearchGroup;
    openSectionLabel: string;
}>();
</script>

<template>
    <SettingsSection :title="group.section.title" :line="group.section.groupLabel" data-settings-result-group>
        <template #actions>
            <SecondaryButton size="small" :href="group.section.href" data-settings-open-section>
                {{ openSectionLabel }}
            </SecondaryButton>
        </template>
        <template v-if="group.showsSwitch && group.section.domainSwitch">
            <DomainSwitchItem :domain-switch="group.section.domainSwitch" />
        </template>
        <template v-for="setting in group.settings" :key="setting.key">
            <SettingControl :setting="setting" />
        </template>
    </SettingsSection>
</template>
