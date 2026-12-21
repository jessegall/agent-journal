<script setup lang="ts">
import { computed } from "vue";
import ScrollPane from "@components/layout/ScrollPane.vue";
import ViewMenu from "@components/menu/ViewMenu.vue";
import ViewPopover from "@components/menu/ViewPopover.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import PanelRecord from "@components/panel/PanelRecord.vue";
import PanelTabs from "@components/tabs/PanelTabs.vue";
import type { ChildScreenTabData, PagePanelData } from "@/generated/types/core";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { useMenuTarget } from "@shared/useContextMenu";

/**
 * The open page of a panel under its header: the row of tabs, or the open page's name where it is no tab, with its view
 * options behind the dots and Close at the end. An open record brings a header of its own in place of these.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: PagePanelData;
}>();

const emit = defineEmits<{
    close: [];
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
    <template v-if="panel.backHref">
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
            <template v-if="VIEW_OPTIONS.length > 0" #menu>
                <template v-if="hasControls">
                    <ViewPopover :options="VIEW_OPTIONS" />
                </template>
                <template v-else>
                    <ViewMenu :label="panel.label" :options="VIEW_OPTIONS" data-panel-menu />
                </template>
            </template>
        </PanelHeader>
        <ScrollPane class="relative"><slot /></ScrollPane>
    </template>
</template>
