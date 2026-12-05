<script setup lang="ts">
import { onBeforeUnmount, onMounted } from "vue";
import { OVERLAY_LAYER_ID } from "@/composables/overlayLayer";
import SideSheetSurface from "@components/dialog/SideSheetSurface.vue";

/**
 * An agent's sheet, such as its terminal, from the right over the agents page in the shell's overlay layer: a click
 * on its backdrop or Escape asks the page to close it.
 */
const props = defineProps<{ label: string; isOpen: boolean }>();
const emit = defineEmits<{ close: []; closed: [] }>();

function closeOnEscape(event: KeyboardEvent): void {
    if (event.key !== "Escape" || event.defaultPrevented || !props.isOpen) return;

    event.preventDefault();
    emit("close");
}

onMounted(() => document.addEventListener("keydown", closeOnEscape));
onBeforeUnmount(() => document.removeEventListener("keydown", closeOnEscape));
</script>

<template>
    <Teleport :to="`#${OVERLAY_LAYER_ID}`" defer>
        <div class="fixed inset-0 z-(--z-scrim) isolate" :class="{ 'pointer-events-none': !isOpen }" data-side-sheet>
            <SideSheetSurface :label="label" :is-open="isOpen" @close="emit('close')" @closed="emit('closed')">
                <slot />
            </SideSheetSurface>
        </div>
    </Teleport>
</template>
