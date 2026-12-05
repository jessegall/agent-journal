<script setup lang="ts">
import { onMounted, useTemplateRef } from "vue";
import PanelContent from "@components/reader/PanelContent.vue";
import { useBesideHost } from "@/composables/sidePanels";
import type { SidePanel } from "@/composables/sidePanels";
import { provideSidePanel, type SidePanelPosition } from "./sidePanelContext";

/**
 * One opened panel as a full-height sheet from the right, showing its record's content over the backdrop beneath it;
 * focus moves into it when it opens.
 */
const props = defineProps<{ panel: SidePanel; index: number; total: number; below: SidePanel | null }>();
const emit = defineEmits<{ closeFrom: [index: number] }>();

const section = useTemplateRef<HTMLElement>("section");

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

onMounted(() => section.value?.focus());
</script>

<template>
    <section
        ref="section"
        tabindex="-1"
        role="region"
        :aria-label="`${panel.label}, sheet ${index + 1} of ${total}`"
        :data-side-panel="panel.recordType"
        class="absolute inset-y-0 right-0 z-[calc(var(--z-scrim)+1)] flex w-[min(560px,calc(100%-16px))] flex-col overflow-hidden border-l border-border-2 bg-raised shadow-lg outline-none transition-transform duration-(--duration-pop) starting:translate-x-full motion-reduce:transition-none"
    >
        <PanelContent :record-type="panel.recordType" :record-key="panel.recordKey" />
    </section>
</template>
