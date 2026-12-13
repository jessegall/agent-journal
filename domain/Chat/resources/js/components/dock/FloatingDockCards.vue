<script setup lang="ts">
import { computed, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import RecordCard from "@components/display/RecordCard.vue";
import FloatingWindow from "@components/layout/FloatingWindow.vue";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import type { DockItemData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * The docked cards this tab floats as windows over every page, each with where it comes from and Dock back.
 */

// ----------[ Setup ]----------

const DOCK_BACK_LABEL = translate("chat.frontend.dock.dock_back");
const ITEMS_HEADER = "X-Floating-Dock-Items";
const RESIZE_LABEL = translate("chat.frontend.dock.resize");

// ----------[ Composables ]----------

const page = usePage<{ floatingDockItems?: DockItemData[] }>();
const { floating, dockBack, move } = useFloatingDockItems();

// ----------[ Computed ]----------

const keys = computed(() => floating.value.map((item) => item.key).join(","));

const shownItems = computed(() =>
    (page.props.floatingDockItems ?? []).filter((item) => keys.value.split(",").includes(item.key)),
);

// ----------[ Watchers ]----------

watch(keys, readItems, { immediate: true });

// ----------[ Methods ]----------

function readItems(named: string): void {
    if (!named) return;

    router.reload({ only: ["floatingDockItems"], headers: { [ITEMS_HEADER]: named } });
}

function positionOf(key: string): WindowPosition {
    const item = floating.value.find((candidate) => candidate.key === key);

    return item ? item.position : { left: 96, top: 96, width: 360, height: 260 };
}
</script>

<template>
    <template v-for="item in shownItems" :key="item.key">
        <FloatingWindow
            :title="item.fromLabel"
            :resize-label="RESIZE_LABEL"
            :position="positionOf(item.key)"
            data-floating-dock-card
            @update:position="move(item.key, $event)"
        >
            <template #controls>
                <IconButton
                    icon="chevron-down"
                    size="xs"
                    :label="DOCK_BACK_LABEL"
                    data-dock-back
                    @click="dockBack(item.key)"
                />
            </template>
            <RecordCard :card="item.card" />
        </FloatingWindow>
    </template>
</template>
