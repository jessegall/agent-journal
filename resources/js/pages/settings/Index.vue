<script setup lang="ts">
import PageHeader from "@components/reader/PageHeader.vue";
import SettingGroups from "./partials/SettingGroups.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { SettingsPage } from "@/generated/types/core";

/**
 * The settings page: every part of the journal's settings as a group, each setting with its control, and the panels
 * domains add to the settings beside them. A switch saves as it is flipped; a text or number saves with its button; a
 * changed setting can go back to its default.
 */

// ----------[ Setup ]----------

defineProps<Required<SettingsPage>>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <PagePanelLayout :panel="panel">
        <div class="h-full overflow-y-auto" data-settings-page>
            <PageHeader :title="title">
                <template #actions>
                    <template v-for="tab in panel.tabs" :key="tab.key">
                        <SecondaryButton size="small" :href="tab.href" :data-settings-panel="tab.key">
                            {{ tab.label }}
                        </SecondaryButton>
                    </template>
                    <SecondaryButton size="small" :href="setupsHref" data-settings-setups>
                        {{ setupsLabel }}
                    </SecondaryButton>
                </template>
            </PageHeader>
            <SettingGroups :groups="groups" :save-label="saveLabel" :reset-label="resetLabel" />
        </div>
        <template v-if="panel.component" #panel>
            <component :is="pageComponent(panel.component)" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
