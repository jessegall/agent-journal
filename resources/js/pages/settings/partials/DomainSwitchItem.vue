<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import DomainSwitchToggle from "./DomainSwitchToggle.vue";
import type { DomainSwitchData } from "@/generated/types/core";

/**
 * A domain's item, named after the domain, with the line on what goes off or comes on with it. A domain the journal cannot
 * run without shows Always on in place of a switch.
 */

// ----------[ Setup ]----------

defineProps<{
    domainSwitch: DomainSwitchData;
}>();
</script>

<template>
    <SettingsItem :title="domainSwitch.label" :line="domainSwitch.line" data-domain-switch-row>
        <template v-if="domainSwitch.isCore">
            <Chip variant="filled" data-domain-always-on>
                <Icon name="lock" :size="12" />
                {{ domainSwitch.alwaysOnLabel }}
            </Chip>
        </template>
        <template v-else>
            <DomainSwitchToggle :domain-switch="domainSwitch" />
        </template>
    </SettingsItem>
</template>
