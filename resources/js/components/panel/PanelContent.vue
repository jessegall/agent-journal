<script setup lang="ts">
import { computed } from "vue";
import ScrollPane from "@components/layout/ScrollPane.vue";
import ViewMenu from "@components/menu/ViewMenu.vue";
import ViewPopover from "@components/menu/ViewPopover.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import PanelPage from "@components/panel/PanelPage.vue";
import PanelRecord from "@components/panel/PanelRecord.vue";
import PanelTabs from "@components/tabs/PanelTabs.vue";
import type { ChildScreenTabData, PagePanelData } from "@/generated/types/core";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * The open page of a panel under its header: the row of tabs, or the open page's name where it is no tab, with its view
 * options behind the dots and Close at the end. A page that brings a header of its own, as an open record does, has no other.
 * While the page loads a spinner stands in its place, and what went wrong when it does not come.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
    isLoading?: boolean;
    hasFailed?: boolean;
}>();

const emit = defineEmits<{
    close: [];
    tryAgain: [];
}>();

const VIEW_OPTIONS = providePanelViewOptions();

// ----------[ Composables ]----------

const panelTarget = useMenuTarget(() => ({ key: "panel", subject: props.panel.key, menu: props.panel.menu }));

// ----------[ Computed ]----------

const hasControls = computed(() => VIEW_OPTIONS.value.some((option) => option.control !== undefined));
const hasOpenTab = computed(() => props.panel.tabs.length > 1 && props.panel.tabs.some(isOpenTab));

// ----------[ Methods ]----------

function isOpenTab(tab: ChildScreenTabData): boolean {
    return tab.key === props.panel.openKey;
}
</script>

<template>
    <template v-if="panel.backHref || panel.hasCustomHeader">
        <PanelRecord :panel="panel">
            <ScrollPane fills><slot /></ScrollPane>
        </PanelRecord>
    </template>
    <template v-else>
        <PanelHeader
            :title="panel.heading ?? panel.label"
            :close-label="panel.closeLabel"
            :data-context-menu="panel.menu ? panelTarget.mark : undefined"
            @close="emit('close')"
        >
            <template v-if="hasOpenTab" #tabs>
                <PanelTabs :tabs="panel.tabs" :open-key="panel.openKey" :label="panel.label" />
            </template>
            <slot v-if="!isLoading" name="actions" />
            <template v-if="VIEW_OPTIONS.length > 0 && !isLoading" #menu>
                <template v-if="hasControls">
                    <ViewPopover :options="VIEW_OPTIONS" />
                </template>
                <template v-else>
                    <ViewMenu :label="panel.label" :options="VIEW_OPTIONS" data-panel-menu />
                </template>
            </template>
        </PanelHeader>
        <PanelPage :is-loading="isLoading" :has-failed="hasFailed" @try-again="emit('tryAgain')">
            <ScrollPane class="relative"><slot /></ScrollPane>
        </PanelPage>
    </template>
</template>
