<script setup lang="ts">
import { computed } from "vue";
import SettingsLoading from "@components/settings/SettingsLoading.vue";
import { pageComponent } from "@layouts/pageComponents";
import SectionSettings from "./SectionSettings.vue";
import type { PageComponentData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's scrolling content: what the section shows above its settings, the settings with their controls,
 * and what it shows below them. They show together once all of them are there, so none moves another.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    section: SettingGroupData;
    sectionComponent: PageComponentData | null;
    sectionBlockComponent: PageComponentData | null;
    sectionFooterComponent: PageComponentData | null;
    emptyText: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const hasSettings = computed(() => {
    const { settings, groups, settingsLabel } = props.section;

    return settings.length > 0 || groups.length > 0 || !props.sectionComponent || Boolean(settingsLabel);
});
</script>

<template>
    <div scroll-region class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-settings-scroll>
        <Suspense :timeout="0">
            <div :key="section.key" class="contents [&>*:last-child:not(.flex-1)]:mb-10">
                <template v-if="sectionComponent">
                    <component :is="pageComponent(sectionComponent)" v-bind="$attrs" />
                </template>
                <template v-if="sectionBlockComponent">
                    <component :is="pageComponent(sectionBlockComponent)" v-bind="$attrs" />
                </template>
                <template v-if="hasSettings">
                    <SectionSettings :section="section" :empty-text="emptyText" />
                </template>
                <template v-if="sectionFooterComponent">
                    <component :is="pageComponent(sectionFooterComponent)" v-bind="$attrs" />
                </template>
            </div>
            <template #fallback><SettingsLoading /></template>
        </Suspense>
    </div>
</template>
