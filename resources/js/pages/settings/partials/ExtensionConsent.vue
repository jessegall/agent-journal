<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import type { ExtensionInstallData, ExtensionLookData } from "@/generated/types/core";

/**
 * The button that installs a version of an extension with its warning, the way into one that is installed, or why it
 * cannot be installed yet. On a phone it stays in sight at the bottom.
 */

// ----------[ Setup ]----------

defineProps<{
    look: Pick<ExtensionLookData, "openLabel" | "warning">;
    extensionInstall: ExtensionInstallData;
}>();
</script>

<template>
    <SettingsContent class="sticky bottom-0 bg-bg @2xl/page:static" data-extension-action>
        <div class="flex flex-col-reverse gap-3 @2xl/page:flex-row @2xl/page:items-center @2xl/page:gap-4">
            <template v-if="extensionInstall.install">
                <PageActionButton :action="extensionInstall.install" size="large" is-primary />
            </template>
            <template v-if="extensionInstall.installedHref">
                <PrimaryButton size="large" :href="extensionInstall.installedHref">{{ look.openLabel }}</PrimaryButton>
            </template>
            <template v-if="extensionInstall.notYet">
                <p class="m-0 text-field text-text-2">{{ extensionInstall.notYet }}</p>
            </template>
            <template v-if="extensionInstall.install">
                <p class="m-0 flex items-center gap-2 text-body text-text-2">
                    <Icon name="warning" :size="14" class="flex-none text-tone-warn" />
                    {{ look.warning }}
                </p>
            </template>
        </div>
    </SettingsContent>
</template>
