<script setup lang="ts">
import { computed } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PageBar from "@components/layout/PageBar.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import PageTabs from "@components/tabs/PageTabs.vue";
import { isOverlayFrame, tellAround } from "@shared/overlay";
import { translate } from "@shared/translate";
import type { ArtifactHeadData, ArtifactLineData } from "@generated/types/artifacts";

/**
 * The header of an artifact's pages: its path and menu, Screens and Source, its history, what a page adds, and Share.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    open: "screens" | "source" | "history" | "comments";
}>();

const IS_FRAMED = isOverlayFrame();

// ----------[ Computed ]----------

const tabs = computed(() => {
    const { screensHref, sourceHref } = props.line;

    if (screensHref === null || sourceHref === null) return [];

    return [
        {
            label: translate(props.head.isSystem ? "artifacts.frontend.page" : "artifacts.frontend.screens"),
            href: screensHref,
            isOpen: props.open === "screens",
        },
        { label: translate("artifacts.frontend.source"), href: sourceHref, isOpen: props.open === "source" },
    ];
});
</script>

<template>
    <PageBar class="min-w-0 gap-1 overflow-x-auto pr-2 pl-4 text-body" :data-context-menu="head.contextMenu?.mark">
        <PagesButton />
        <Breadcrumbs :steps="line.steps" :title="line.here">
            <h1 class="m-0 truncate text-body font-medium" data-artifact-title>{{ line.here }}</h1>
        </Breadcrumbs>
        <template v-if="head.contextMenu">
            <ItemMenuButton :mark="head.contextMenu.mark" :subject="head.title" />
        </template>
        <span class="flex-1" />
        <template v-if="tabs.length > 0">
            <PageTabs :tabs="tabs" :label="translate('artifacts.frontend.views')" />
        </template>
        <template v-if="head.commentsHref">
            <IconButton
                icon="speech"
                size="lg"
                round
                :label="translate('artifacts.frontend.comments')"
                :href="head.commentsHref"
                :pressed="open === 'comments'"
            />
        </template>
        <IconButton
            icon="clock"
            size="lg"
            round
            :label="translate('artifacts.frontend.history')"
            :href="head.historyHref"
            :pressed="open === 'history'"
        />
        <slot />
        <PageActionButton class="ml-1" :action="head.share" is-primary data-artifact-share />
        <template v-if="IS_FRAMED">
            <CloseButton
                :label="translate('core.frontend.overlay.close')"
                data-overlay-close
                @click="tellAround({ overlay: 'close' })"
            />
        </template>
    </PageBar>
</template>
