<script setup lang="ts">
import DialogBody from "@components/dialog/DialogBody.vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Scrim from "@components/dialog/Scrim.vue";

/**
 * Comes up from the bottom of a phone with what stands in a menu or a panel on a wide window. It keeps the focus inside;
 * Escape and a press beside it ask the owner to close it. The page behind it is dark, unless it keeps that in sight.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        isOpen: boolean;
        label: string;
        raised?: boolean;
        keepsPageInSight?: boolean;
        initialFocus?: string;
    }>(),
    {
        raised: false,
        keepsPageInSight: false,
        initialFocus: "[data-sheet]",
    },
);

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <DialogRoot :open="isOpen" position="bottom" :raised="raised" :initial-focus="initialFocus" @close="emit('close')">
        <Scrim :strength="keepsPageInSight ? 'none' : 'full'" @close="emit('close')" />
        <div
            role="dialog"
            aria-modal="true"
            :aria-label="label"
            class="relative z-(--z-dialog) m-2 mb-[max(8px,env(safe-area-inset-bottom))] flex max-h-[80dvh] w-full flex-col overflow-hidden rounded-card border border-border-2 bg-raised text-body text-text shadow-(--shadow-window)"
        >
            <DialogBody tabindex="-1" class="outline-none" data-sheet><slot /></DialogBody>
        </div>
    </DialogRoot>
</template>
