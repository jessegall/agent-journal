<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import PanZoomArea from "@components/layout/PanZoomArea.vue";
import DiagramDrawing from "@components/reading/DiagramDrawing.vue";
import type { DiagramPlan } from "@components/reading/diagramPlan";
import { translate } from "@shared/translate";

/**
 * A diagram on the whole screen, to move and to zoom.
 */

// ----------[ Setup ]----------

defineProps<{
    plan: DiagramPlan;
    isOpen: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <DialogRoot :open="isOpen" @close="emit('close')">
        <div
            role="dialog"
            aria-modal="true"
            tabindex="-1"
            class="absolute inset-0 mt-0! flex flex-col bg-bg outline-none"
            :aria-label="translate('core.frontend.reading.diagram')"
            data-diagram-window
        >
            <PanZoomArea
                :width="plan.width"
                :height="plan.height"
                :label="translate('core.frontend.reading.diagram')"
                starts-left
            >
                <DiagramDrawing :plan="plan" />
                <template #tools>
                    <div class="flex py-0.5 pr-0.5">
                        <IconButton
                            icon="restore"
                            size="sm"
                            :label="translate('core.frontend.words.close')"
                            @click="emit('close')"
                        />
                    </div>
                </template>
            </PanZoomArea>
        </div>
    </DialogRoot>
</template>
