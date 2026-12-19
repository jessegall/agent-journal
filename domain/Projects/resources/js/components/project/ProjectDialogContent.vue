<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import DialogFooter from "@components/dialog/DialogFooter.vue";
import { dialogPageClose } from "@shared/dialogPage";

/**
 * The content of a dialog page about projects: a line that says what it is for, what it offers, and a button that closes
 * it.
 */

// ----------[ Setup ]----------

defineProps<{
    line: string;
    closeLabel: string;
}>();

const CLOSE_DIALOG = dialogPageClose();
</script>

<template>
    <div class="flex flex-col gap-4">
        <p class="m-0 px-4 pt-4 text-small text-text-2">{{ line }}</p>
        <slot />
        <DialogFooter>
            <GhostButton @click="CLOSE_DIALOG?.()">{{ closeLabel }}</GhostButton>
        </DialogFooter>
    </div>
</template>
