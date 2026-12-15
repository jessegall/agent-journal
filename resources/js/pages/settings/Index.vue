<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import UpdateBar from "@components/feedback/UpdateBar.vue";
import SearchField from "@components/form/SearchField.vue";
import SectionNavigation from "@components/navigation/SectionNavigation.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideSettingLabels } from "./partials/settingLabels";
import SectionHeader from "./partials/SectionHeader.vue";
import SectionContent from "./partials/SectionContent.vue";
import type { SettingsPageLayout } from "@/generated/types/core";

/**
 * The settings page: the page's header, a sidebar of grouped links to the sections on the left, and on the right the open section's header and search, with
 * what the section shows above its settings and the settings with their controls scrolling below; the panels domains
 * add stand beside them.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<SettingsPageLayout>>();

defineOptions({
    inheritAttrs: false,
});

const POLL_INTERVAL = 2000;

// ----------[ State ]----------

const words = ref("");

// ----------[ Composables ]----------

const barPoll = usePoll(POLL_INTERVAL, { only: ["updateBar"] }, { autoStart: false, background: "pause" });

// ----------[ Watchers ]----------

watch(() => props.updateBar?.state === "working", followWorking, { immediate: true });

// ----------[ Lifecycle ]----------

provideSettingLabels({
    save: props.saveLabel,
    cancel: props.cancelLabel,
    reset: props.resetLabel,
    changed: props.changedLabel,
    default: props.defaultLabel,
});

// ----------[ Methods ]----------

function followWorking(isWorking: boolean): void {
    if (isWorking) {
        barPoll.start();
    } else {
        barPoll.stop();
    }
}
</script>

<template>
    <PagePanelLayout :panel="panel">
        <div class="flex h-full min-h-0 flex-col" data-settings-page>
            <template v-if="updateBar">
                <UpdateBar :bar="updateBar" />
            </template>
            <PageHeader :title="title" />
            <div class="flex min-h-0 flex-1">
                <aside class="w-75 flex-none overflow-y-auto border-r border-line pb-4" scroll-region data-settings-sidebar>
                    <SectionNavigation :groups="sectionGroups" :label="title" />
                </aside>
                <div class="flex min-h-0 min-w-0 flex-1 flex-col">
                    <SectionHeader :section="section" :tabs="panel.tabs" :has-search="section.settings.length > 0" />
                    <template v-if="section.settings.length > 0">
                        <SearchField v-model="words" :label="searchLabel" data-settings-search />
                    </template>
                    <SectionContent
                        v-bind="$attrs"
                        :section="section"
                        :section-component="sectionComponent"
                        :changed-line="changedLine"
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
