<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import DomainSwitchItem from "./DomainSwitchItem.vue";
import SettingControl from "./SettingControl.vue";
import type { SettingSearchGroup } from "./settingSearch";

/**
 * One section the search found: its name, whether it is the journal's own or a domain, Open section, and its matching
 * rows in one framed block, the domain's own row first when the section's name matched.
 */

// ----------[ Setup ]----------

defineProps<{
    group: SettingSearchGroup;
    words: string;
    openSectionLabel: string;
}>();
</script>

<template>
    <section class="flex flex-col gap-2" data-settings-result-group>
        <div class="flex items-center gap-2 px-0.5">
            <h3 class="text-body font-semibold text-text">{{ group.section.title }}</h3>
            <span class="text-small text-text-3">{{ group.section.groupLabel }}</span>
            <GhostButton size="small" :href="group.section.href" class="ml-auto" data-settings-open-section>
                {{ openSectionLabel }}
                <Icon name="chevron" :size="12" />
            </GhostButton>
        </div>
        <div class="rounded-card border border-line">
            <template v-if="group.showsSwitch && group.section.domainSwitch">
                <DomainSwitchItem :domain-switch="group.section.domainSwitch" :marked="words" />
            </template>
            <template v-for="setting in group.settings" :key="setting.key">
                <SettingControl :setting="setting" :marked="words" />
            </template>
        </div>
    </section>
</template>
