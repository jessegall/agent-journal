<script setup lang="ts">
import PanelContent from "@components/reader/PanelContent.vue";
import { useBesideHost } from "@/composables/sidePanels";
import type { SidePanel } from "@/composables/sidePanels";
import SideSheetSurface from "@components/dialog/SideSheetSurface.vue";
import { provideSidePanel, type SidePanelPosition } from "./sidePanelContext";

/**
 * One opened panel as a full-height sheet from the right, showing its record's content over the backdrop beneath it.
 */
const props = defineProps<{ panel: SidePanel; index: number; total: number; below: SidePanel | null }>();
const emit = defineEmits<{ closeFrom: [index: number] }>();

const besideHost = useBesideHost();

provideSidePanel({
    backLabel: props.below?.label ?? null,
    back: () => emit("closeFrom", props.index),
    close: () => emit("closeFrom", props.index),
    get move(): SidePanelPosition["move"] {
        const host = besideHost.value;

        return host === null
            ? null
            : {
                  label: host.label,
                  icon: "layout",
                  run: () => {
                      host.show(props.panel.recordType, props.panel.recordKey, props.panel.label);
                      emit("closeFrom", props.index);
                  },
              };
    },
});
</script>

<template>
    <SideSheetSurface :label="`${panel.label}, sheet ${index + 1} of ${total}`" :data-side-panel="panel.recordType">
        <PanelContent :record-type="panel.recordType" :record-key="panel.recordKey" />
    </SideSheetSurface>
</template>
