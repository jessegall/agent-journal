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
 * The settings page: its header and search on top, and below them, scrolling, every group of settings with their
 * controls, and the panels domains add beside them.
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
        <div class="flex h-full min-h-0 flex-col" data-settings-page>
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
            <div scroll-region class="@container min-h-0 flex-1 overflow-y-auto" data-settings-scroll>
                <p class="px-5.5 pt-3.5 text-small text-text-2" data-settings-changed-line>{{ changedLine }}</p>
                <SettingGroups :groups="groups" :words="words" :no-match-text="noMatchText" />
            </div>
        </div>
        <template v-if="panel.component" #panel>
            <component :is="pageComponent(panel.component)" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
