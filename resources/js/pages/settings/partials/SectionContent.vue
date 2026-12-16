<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import SectionSettings from "./SectionSettings.vue";
import type { PageComponentData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's scrolling content: what the section shows above its settings, and the settings with their
 * controls.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    sectionComponent: PageComponentData | null;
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
        <template v-if="section.settings.length > 0 || !sectionComponent || section.settingsLabel">
            <SectionSettings :section="section" :empty-text="emptyText" />
        </template>
    </div>
</template>
