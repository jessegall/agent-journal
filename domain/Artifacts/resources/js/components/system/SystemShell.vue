<script setup lang="ts">
import PageTabs from "@components/tabs/PageTabs.vue";
import { translate } from "@shared/translate";
import type { ArtifactHeadData, ArtifactLineData, SystemHeadData } from "@generated/types/artifacts";
import ArtifactHeader from "../ArtifactHeader.vue";

/**
 * The frame of a design system's pages: the artifact's header, its tabs with the version, and the open tab below.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    systemHead: SystemHeadData;
}>();
</script>

<template>
    <div class="flex h-full min-h-0 flex-1 flex-col" data-system-page>
        <ArtifactHeader :head="head" :line="line" open="screens" />
        <div class="flex h-11 flex-none items-center gap-2 border-b border-line pr-2 pl-2.5">
            <PageTabs :tabs="systemHead.tabs" :label="translate('artifacts.frontend.views')" />
            <span class="flex-1" />
            <span class="hidden truncate pr-2 text-body text-text-3 @min-[640px]:block">
                {{ systemHead.versionLine }}
            </span>
        </div>
        <slot />
    </div>
</template>
