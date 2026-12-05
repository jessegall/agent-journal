<script setup lang="ts">
import { onBeforeUnmount, onMounted } from "vue";
import { OVERLAY_LAYER_ID } from "@/composables/overlayLayer";
import Scrim from "@components/dialog/Scrim.vue";
import SideSheetSurface from "@components/dialog/SideSheetSurface.vue";

/**
 * An agent's sheet, such as its terminal, from the right over the agents page in the shell's overlay layer: a click
 * on its backdrop or Escape asks the page to close it.
 */
defineProps<{ label: string }>();
const emit = defineEmits<{ close: [] }>();

function closeOnEscape(event: KeyboardEvent): void {
    if (event.key !== "Escape" || event.defaultPrevented) return;

    event.preventDefault();
    emit("close");
}

onMounted(() => document.addEventListener("keydown", closeOnEscape));
onBeforeUnmount(() => document.removeEventListener("keydown", closeOnEscape));
</script>

<template>
    <Teleport :to="`#${OVERLAY_LAYER_ID}`" defer>
        <div class="fixed inset-0 z-(--z-scrim) isolate" data-side-sheet>
            <Scrim @close="emit('close')" />
            <SideSheetSurface :label="label">
                <slot />
            </SideSheetSurface>
        </div>
    </Teleport>
</template>
