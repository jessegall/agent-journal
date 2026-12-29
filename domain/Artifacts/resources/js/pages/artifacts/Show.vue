<script setup lang="ts">
import PageBar from "@components/layout/PageBar.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import type { ArtifactShowPage } from "@generated/types/artifacts";
import ScreenFrame from "../../components/ScreenFrame.vue";

/**
 * The page of an artifact: its title, who made the version and its screen. The line above the screen stays while the
 * screen scrolls.
 */

// ----------[ Setup ]----------

defineProps<Pick<ArtifactShowPage, "heading" | "madeBy" | "frame">>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-artifact-page>
        <PageBar class="gap-2 pr-2 pl-4 text-body">
            <PagesButton />
            <span class="truncate font-medium" data-artifact-title>{{ heading }}</span>
            <span v-if="madeBy !== null" class="shrink-0 text-text-3" data-artifact-made-by>{{ madeBy }}</span>
        </PageBar>
        <div class="min-h-0 flex-1 overflow-auto p-4" scroll-region>
            <ScreenFrame v-if="frame !== null" :frame="frame" />
        </div>
    </div>
</template>
