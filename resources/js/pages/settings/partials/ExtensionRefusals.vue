<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import type { ExtensionLookData } from "@/generated/types/core";

/**
 * Why a version of an extension does not fit this journal, and the way to look at it again.
 */

// ----------[ Setup ]----------

defineProps<{
    look: Pick<ExtensionLookData, "missingTitle" | "refusals" | "checkAgainLabel" | "nothingInstalled">;
    isChecking: boolean;
}>();

const emit = defineEmits<{
    check: [];
}>();
</script>

<template>
    <SettingsSection :title="look.missingTitle" data-extension-refusals>
        <template v-for="reason in look.refusals" :key="reason">
            <SettingsItem :title="reason">
                <template #lead><Icon name="close" :size="14" class="flex-none text-danger" /></template>
            </SettingsItem>
        </template>
    </SettingsSection>
    <SettingsContent>
        <div class="flex flex-wrap items-center gap-4">
            <SecondaryButton size="large" :pending="isChecking" @click="emit('check')">
                {{ look.checkAgainLabel }}
            </SecondaryButton>
            <p class="m-0 text-body text-text-2">{{ look.nothingInstalled }}</p>
        </div>
    </SettingsContent>
</template>
