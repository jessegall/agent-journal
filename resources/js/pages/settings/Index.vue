<script setup lang="ts">
import { ref } from "vue";
import SearchField from "@components/form/SearchField.vue";
import SectionNavigation from "@components/navigation/SectionNavigation.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideSettingLabels } from "./partials/settingLabels";
import SectionHeader from "./partials/SectionHeader.vue";
import SectionSettings from "./partials/SectionSettings.vue";
import type { SettingsPageLayout } from "@/generated/types/core";

/**
 * The settings page: a link to every section on the left, and on the right the open section's header and search, with
 * what the section shows above its settings and the settings with their controls scrolling below; the panels domains
 * add stand beside them.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<SettingsPageLayout>>();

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
        <div class="flex h-full min-h-0" data-settings-page>
            <aside
                class="flex w-50 flex-none flex-col gap-2 overflow-y-auto border-r border-line px-2 py-3"
                data-settings-sidebar
            >
                <p class="px-2 text-small font-semibold text-text-3">{{ title }}</p>
                <SectionNavigation :links="sectionLinks" :label="title" />
            </aside>
            <div class="flex min-h-0 min-w-0 flex-1 flex-col">
                <SectionHeader :section="section" :tabs="panel.tabs" />
                <SearchField v-model="words" :label="searchLabel" data-settings-search />
                <div scroll-region class="min-h-0 flex-1 overflow-y-auto" data-settings-scroll>
                    <template v-if="sectionComponent">
                        <component :is="pageComponent(sectionComponent)" v-bind="$attrs" />
                    </template>
                    <template v-if="section.settings.length > 0">
                        <p class="px-5.5 pt-3.5 text-small text-text-2" data-settings-changed-line>{{ changedLine }}</p>
                    </template>
                    <SectionSettings
                        :section="section"
                        :words="words"
                        :no-match-text="noMatchText"
                        :empty-text="emptyText"
                    />
                </div>
            </div>
        </div>
        <template v-if="panel.component" #panel>
            <component :is="pageComponent(panel.component)" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
