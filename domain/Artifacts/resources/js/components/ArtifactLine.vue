<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import { translate } from "@shared/translate";
import type { ArtifactHeadData, ArtifactLineData } from "@generated/types/artifacts";
import type { ReaderTitleExtensionData } from "@generated/types/core";

/**
 * The line above a version, which stays while the page scrolls: who made it, that a newer one is there, and Bring back
 * for an earlier one.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    titleExtensions: ReaderTitleExtensionData[];
}>();

defineSlots<{
    default?(): unknown;
}>();
</script>

<template>
    <div class="flex min-h-10 flex-none flex-wrap items-center gap-2 border-b border-line px-4 text-body text-text-2">
        <span v-if="line.madeBy !== null" data-artifact-made-by>{{ line.madeBy }}</span>
        <span v-if="line.bringBack !== null" class="text-text-3">{{ translate("artifacts.frontend.earlier") }}</span>
        <template v-for="part in titleExtensions" :key="part.component.path">
            <PageComponent :named="part.component" :part="part" />
        </template>
        <span class="flex-1" />
        <Link
            v-if="head.newest > line.version"
            :href="head.newestHref"
            class="rounded-control bg-chip px-2 py-1 font-medium text-text hover:bg-hover"
            data-artifact-newer
        >
            {{ translate("artifacts.frontend.newer", { version: head.newest }) }}
        </Link>
        <slot />
        <PageActionButton v-if="line.bringBack !== null" :action="line.bringBack" />
    </div>
</template>
