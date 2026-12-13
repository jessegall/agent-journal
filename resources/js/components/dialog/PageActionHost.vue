<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onUnmounted } from "vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import Icon from "@components/icon/Icon.vue";
import GhostButton from "@components/button/GhostButton.vue";
import DangerButton from "@components/button/DangerButton.vue";
import { providePageActions } from "@/composables/usePageActions";
import type { PageActionData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * Runs every action drawn inside it, such as from a header, a menu or an item, and asks the question of one that has it
 * in one dialog. An action that names a dialog is handed on.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    dialog: [action: PageActionData];
}>();

// ----------[ Composables ]----------

const { pendingAction, confirm, cancel } = providePageActions((action) => emit("dialog", action));

// ----------[ Lifecycle ]----------

onUnmounted(router.on("navigate", cancel));
</script>

<template>
    <slot />
    <template v-if="pendingAction">
        <AlertDialog
            :open="true"
            :title="pendingAction.confirm ?? pendingAction.label"
            initial-focus="[data-action-cancel]"
            data-action-question
            @close="cancel"
        >
            <template #mark><Icon name="warning" :size="16" /></template>
            <template #footer>
                <GhostButton data-action-cancel @click="cancel">
                    {{ translate("core.frontend.dialog.page_action_host.cancel") }}
                </GhostButton>
                <DangerButton data-action-confirm @click="confirm">{{ pendingAction.label }}</DangerButton>
            </template>
        </AlertDialog>
    </template>
</template>
