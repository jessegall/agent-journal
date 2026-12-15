<script setup lang="ts">
import { ref } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import SearchField from "@components/form/SearchField.vue";
import { provideSettingLabels } from "./partials/settingLabels";
import SettingGroups from "./partials/SettingGroups.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import type { SettingsPage } from "@/generated/types/core";

/**
 * The settings page: a search that filters them, every part of the journal's settings as a group, each setting with its
 * control, and the panels domains add to the settings beside them. A switch saves as it is flipped; a text or number saves with its button; a
 * changed setting can go back to its default.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<SettingsPage>>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const words = ref("");

// ----------[ Lifecycle ]----------

provideSettingLabels({
    save: props.saveLabel,
    cancel: props.cancelLabel,
    reset: props.resetLabel,
    changed: props.changedLabel,
    default: props.defaultLabel,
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
            <SearchField v-model="words" :label="searchLabel" data-settings-search />
            <p class="px-5.5 pt-3.5 text-small text-text-2" data-settings-changed-line>{{ changedLine }}</p>
            <SettingGroups :groups="groups" :words="words" :no-match-text="noMatchText" />
        </div>
        <template v-if="panel.component" #panel>
            <component :is="pageComponent(panel.component)" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
