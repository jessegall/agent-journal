<script setup lang="ts">
import Dialog from "@components/dialog/Dialog.vue";
import ShortcutList from "@components/shell/ShortcutList.vue";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { translate } from "@shared/translate";

/**
 * The shortcuts that work now, each with its keys and what it does.
 */

// ----------[ Composables ]----------

const { isHelpOpen } = useShellOverlays();
</script>

<template>
    <Dialog
        :open="isHelpOpen"
        :title="translate('core.frontend.shell.keyboard_help.keyboard_shortcuts')"
        @close="isHelpOpen = false"
    >
        <ShortcutList class="px-4 py-4" />
    </Dialog>
</template>
