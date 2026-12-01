<script setup lang="ts">
import Button from "@library/Button";
import { computed, onMounted, useTemplateRef } from "vue";
import PanelContent from "@/components/library/PanelContent.vue";
import { useBesideHost } from "@/composables/sidePanels";
import type { SidePanel } from "@/composables/sidePanels";
import { provideSidePanel } from "./sidePanelContext";

/**
 * One side panel of the stack, showing its record's content. A panel under the top one moves left and in and dims,
 * and clicking its edge returns to it; past the third it waits hidden.
 */
const props = defineProps<{ panel: SidePanel; index: number; total: number; below: SidePanel | null }>();
const emit = defineEmits<{ closeFrom: [index: number] }>();


const depth = computed(() => props.total - 1 - props.index);
const step = computed(() => Math.min(depth.value, 2));
const place = computed(() => ({
    right: `${8 + step.value * 22}px`,
    top: `${8 + step.value * 7}px`,
    bottom: `${8 + step.value * 7}px`,
}));

const section = useTemplateRef<HTMLElement>("section");

const besideHost = useBesideHost();

provideSidePanel({
    backLabel: props.below?.label ?? null,
    back: () => emit("closeFrom", props.index),
    close: () => emit("closeFrom", props.index),
    get move() {
        const host = besideHost.value;

        return host === null
            ? null
            : {
                  label: host.label,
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
        :aria-label="`${panel.label}, side panel ${index + 1} of ${total}`"
        :data-side-panel="panel.recordType"
        class="pointer-events-auto absolute flex w-[min(560px,calc(100%-16px))] flex-col overflow-hidden rounded-card border border-border-2 bg-raised shadow-lg transition-[right,top,bottom,opacity] duration-200 outline-none"
        :class="[depth > 0 && 'opacity-80', depth > 2 && 'invisible']"
        :style="place"
    >
        <template v-if="depth > 0">
            <Button
                variant="bare"
                class="absolute inset-y-0 left-0 z-10 w-[22px] cursor-pointer"
                :aria-label="`Back to ${panel.label}`"
                @click="emit('closeFrom', index + 1)"
            />
        </template>
        <PanelContent :record-type="panel.recordType" :record-key="panel.recordKey" />
    </section>
</template>
