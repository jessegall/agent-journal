<script setup lang="ts">
import { pageComponent } from "@layouts/pageComponents";
import SectionSettings from "./SectionSettings.vue";
import type { PageComponentData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's scrolling content: what the section shows above its settings, the line of what changed, and the
 * settings with their controls.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    sectionComponent: PageComponentData | null;
    changedLine: string;
    words: string;
    noMatchText: string;
    emptyText: string;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div scroll-region class="min-h-0 flex-1 overflow-y-auto" data-settings-scroll>
        <template v-if="sectionComponent">
            <component :is="pageComponent(sectionComponent)" v-bind="$attrs" />
        </template>
        <template v-if="section.settings.length > 0">
            <p class="px-5.5 pt-3.5 text-small text-text-2" data-settings-changed-line>
                {{ changedLine }}
            </p>
        </template>
        <template v-if="section.settings.length > 0 || !sectionComponent">
            <SectionSettings :section="section" :words="words" :no-match-text="noMatchText" :empty-text="emptyText" />
        </template>
    </div>
</template>
