<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import type { ExtensionFetchData, SetupOptionData } from "@/generated/types/core";

/**
 * What a look could not read, and the accounts: those to read it with, those that could not see it, and another one.
 */

// ----------[ Setup ]----------

defineProps<{
    fetch: ExtensionFetchData;
}>();

const emit = defineEmits<{
    choose: [account: SetupOptionData];
}>();
</script>

<template>
    <SettingsSection :title="fetch.title" :line="fetch.text" aria-live="polite" data-extension-accounts>
        <template v-for="account in fetch.choices" :key="account.choice">
            <SettingsItem
                :title="account.title"
                :line="account.line"
                is-button
                data-extension-account
                @press="emit('choose', account)"
            >
                <template #lead><IconTile :icon="account.icon" /></template>
            </SettingsItem>
        </template>
        <template v-for="account in fetch.accounts" :key="account.name">
            <SettingsItem :title="account.name" :line="account.line" is-quiet>
                <template #lead>
                    <span class="relative flex">
                        <IconTile :icon="fetch.icon" />
                        <span
                            class="absolute -right-1 -bottom-1 flex size-3.5 items-center justify-center rounded-full bg-bg"
                        >
                            <Icon name="close" :size="10" class="text-danger" />
                        </span>
                    </span>
                </template>
            </SettingsItem>
        </template>
        <template v-if="fetch.connectHref">
            <SettingsItem :title="fetch.connectLabel" :line="fetch.connectLine" :href="fetch.connectHref">
                <template #lead><IconTile icon="plus" /></template>
            </SettingsItem>
        </template>
    </SettingsSection>
</template>
