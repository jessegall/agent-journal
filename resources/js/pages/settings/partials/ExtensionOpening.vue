<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import type { ExtensionDetailData } from "@/generated/types/core";

/**
 * The way into an installed extension, and that it was installed.
 */

// ----------[ Setup ]----------

defineProps<{
    detail: Pick<ExtensionDetailData, "openHref" | "openLabel" | "installedLine">;
}>();
</script>

<template>
    <SettingsContent>
        <div class="flex flex-wrap items-center gap-4">
            <template v-if="detail.openHref">
                <PrimaryButton size="large" :href="detail.openHref">{{ detail.openLabel }}</PrimaryButton>
            </template>
            <template v-if="detail.installedLine">
                <p class="m-0 flex items-center gap-2 text-body text-text-2">
                    <Icon name="tick" :size="14" class="text-good" />
                    {{ detail.installedLine }}
                </p>
            </template>
        </div>
    </SettingsContent>
</template>
