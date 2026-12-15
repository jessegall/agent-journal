<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import CaptionBar from "@components/layout/CaptionBar.vue";
import PanelTitle from "@components/layout/PanelTitle.vue";
import ReaderFieldList from "@components/reader/ReaderFieldList.vue";
import type { VersionPanelData } from "@/generated/types/core";

/**
 * The settings' Updates panel: where the version stands, the version that runs, the newest one of its branch, and
 * Update now.
 */

// ----------[ Setup ]----------

defineProps<{
    updates: VersionPanelData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <section class="flex min-h-0 flex-1 flex-col" data-updates-panel>
        <PanelTitle :title="updates.title" />
        <div class="flex-1 p-4">
            <ReaderFieldList :fields="updates.fields" />
        </div>
        <CaptionBar caption="" edge="bottom">
            <PageActionButton :action="updates.updateAction" is-primary />
        </CaptionBar>
    </section>
</template>
