<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import { provideActionScope } from "@shared/usePageActions";
import type { DangerSectionData } from "@/generated/types/core";

/**
 * The Danger section at the end of the System page: each action that cannot be undone, with the line that says what it
 * does and its button, which asks first or opens its dialog.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    danger: DangerSectionData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Lifecycle ]----------

provideActionScope(() => props.danger.forms);
</script>

<template>
    <SettingsSection :title="danger.title" data-system-danger>
        <template v-for="item in danger.actions" :key="item.title">
            <SettingsItem :title="item.title" :line="item.line">
                <PageActionButton :action="item.action" is-outlined />
            </SettingsItem>
        </template>
    </SettingsSection>
</template>
