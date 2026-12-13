<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import SettingControl from "./partials/SettingControl.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { SettingsPage } from "@/generated/types/core";

/**
 * The settings page: every part of the journal's settings as a group, each setting with its control. A switch saves as
 * it is flipped; a text or number saves with its button; a changed setting can go back to its default.
 */

// ----------[ Setup ]----------

defineProps<SettingsPage>();
</script>

<template>
    <div class="h-full overflow-y-auto" data-settings-page>
        <PageHeader :title="title">
            <template #actions>
                <SecondaryButton size="small" :href="setupsHref" data-settings-setups>
                    {{ setupsLabel }}
                </SecondaryButton>
            </template>
        </PageHeader>
        <div class="flex max-w-190 flex-col gap-6 px-5.5 py-4.5">
            <template v-for="group in groups" :key="group.title">
                <TitledSection :title="group.title" :level="2" data-setting-group>
                    <template v-for="setting in group.settings" :key="setting.key">
                        <SettingControl :setting="setting" :save-label="saveLabel" :reset-label="resetLabel" />
                    </template>
                </TitledSection>
            </template>
        </div>
    </div>
</template>
