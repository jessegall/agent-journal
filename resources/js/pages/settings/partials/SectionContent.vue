<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import SectionSettings from "./SectionSettings.vue";
import type { PageComponentData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's scrolling content: what the section shows above its settings, the settings with their controls,
 * and what it shows below them.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    sectionComponent: PageComponentData | null;
    sectionBlockComponent: PageComponentData | null;
    sectionFooterComponent: PageComponentData | null;
    emptyText: string;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div scroll-region class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-settings-scroll>
        <template v-if="sectionComponent">
            <component :is="pageComponent(sectionComponent)" v-bind="$attrs" />
        </template>
        <template v-if="sectionBlockComponent">
            <component :is="pageComponent(sectionBlockComponent)" v-bind="$attrs" />
        </template>
        <template v-if="section.settings.length > 0 || !sectionComponent || section.settingsLabel">
            <SectionSettings :section="section" :empty-text="emptyText" />
        </template>
        <template v-if="sectionFooterComponent">
            <component :is="pageComponent(sectionFooterComponent)" v-bind="$attrs" />
        </template>
    </div>
</template>
