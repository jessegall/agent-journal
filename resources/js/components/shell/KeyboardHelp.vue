<script setup lang="ts">
import Dialog from "@components/dialog/Dialog.vue";
import ShortcutList from "@components/shell/ShortcutList.vue";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { translate } from "@shared/translate";

/**
 * The keyboard help, a modal dialog over the page as the design draws it: a plain title over one list of the shortcuts
 * that work now, each declared by the part that handles it, its keys in KeyboardKey right-aligned on the left and what they do on the right. It scrolls inside the dialog,
 * traps the focus, and Escape closes it and gives the focus back to what opened it.
 */

// ----------[ Composables ]----------

const { isHelpOpen } = useShellOverlays();
</script>

<template>
    <Dialog
        :open="isHelpOpen"
        :title="translate('core.frontend.shell.keyboard_help.keyboard_shortcuts')"
        size="md"
        :header="false"
        @close="isHelpOpen = false"
    >
        <div class="flex max-h-[70dvh] flex-col gap-3 overflow-y-auto px-4 py-3.5">
            <h2 class="m-0 text-body font-semibold text-text">
                {{ translate("core.frontend.shell.keyboard_help.keyboard_shortcuts") }}
            </h2>
            <ShortcutList />
        </div>
    </Dialog>
</template>
