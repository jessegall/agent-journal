<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import IconButton from "@components/button/IconButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import PageBar from "@components/layout/PageBar.vue";
import ShippedMark from "@components/shipped/ShippedMark.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import type {
    BreadcrumbData,
    ChildScreenTabData,
    EditorFieldsData,
    EditorTextData,
    PagePanelData,
    ShippedStateData,
} from "@generated/types/core";

/**
 * The full page of one text: the way back to its list, its name and menu, the buttons of its panels at the right, and one
 * panel beside the text when it is open.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    text: EditorTextData;
    textFields: EditorFieldsData;
    panels: ChildScreenTabData[];
    panel: PagePanelData;
    shipped: ShippedStateData | null;
}>();

const emit = defineEmits<{
    compare: [];
}>();

const PANEL_WIDTH = 340;

// ----------[ Composables ]----------

const page = usePage<{ breadcrumbs: BreadcrumbData[] }>();
</script>

<template>
    <PagePanelLayout :panel="panel" :named-pages="panels" :width="PANEL_WIDTH">
        <template #default="{ panel: shownPanel }">
            <PageBar
                class="gap-1 pr-2 pl-4 text-body"
                :data-context-menu="textFields.contextMenu?.mark"
                data-editor-header
            >
                <PagesButton />
                <Breadcrumbs :steps="page.props.breadcrumbs" :title="title">
                    <h1 class="m-0 truncate text-body font-medium">{{ title }}</h1>
                </Breadcrumbs>
                <template v-if="textFields.contextMenu">
                    <ItemMenuButton :mark="textFields.contextMenu.mark" :subject="title" />
                </template>
                <span class="flex-1" />
                <template v-if="shipped">
                    <ShippedMark :state="shipped" @view="emit('compare')" />
                </template>
                <template v-if="text.primaryAction">
                    <PageActionButton
                        :action="text.primaryAction"
                        is-primary
                        class="max-sm:min-w-20 max-sm:shrink-[99999]"
                    />
                </template>
                <template v-for="tab in panels" :key="tab.key">
                    <IconButton
                        :icon="tab.icon"
                        size="lg"
                        round
                        :label="tab.label"
                        :href="tab.key === shownPanel.openKey ? panel.closeHref : tab.href"
                        :pressed="tab.key === shownPanel.openKey"
                        preserve-state
                        data-editor-panel-button
                    />
                </template>
            </PageBar>
            <div class="relative min-h-0 flex-1 overflow-y-auto" scroll-region><slot /></div>
            <slot name="notice" />
        </template>
        <template #panel><slot name="panel" /></template>
    </PagePanelLayout>
</template>
