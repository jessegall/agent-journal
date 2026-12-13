<script setup lang="ts">
import { router, useProp } from "@inertiajs/vue3";
import { computed, onUnmounted, ref } from "vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import Icon from "@components/icon/Icon.vue";
import GhostButton from "@components/button/GhostButton.vue";
import DangerButton from "@components/button/DangerButton.vue";
import { providePageActions } from "@/composables/usePageActions";
import type { DialogDraftData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * Runs every action drawn on the page inside it, such as from a header, a menu or an item: it asks the question of one
 * that has it and opens the form the action was chosen with. Both close when the page's path changes.
 */

// ----------[ State ]----------

const shownPath = ref(window.location.pathname);

// ----------[ Composables ]----------

const { pending, opened, confirm, cancel, closeForm } = providePageActions();
const dialogDraft = useProp<DialogDraftData | null>("dialogDraft");

// ----------[ Computed ]----------

const pendingAction = computed(() => pending.value?.action ?? null);
const shownDraft = computed(() => dialogDraft.value.value ?? null);

// ----------[ Lifecycle ]----------

onUnmounted(router.on("navigate", closeOnNewPath));

// ----------[ Methods ]----------

function closeOnNewPath(): void {
    const path = window.location.pathname;

    if (path === shownPath.value) return;

    shownPath.value = path;
    cancel();
    closeForm();
}
</script>

<template>
    <slot />
    <template v-if="opened?.form">
        <CreationDialog
            :form="opened.form"
            :is-drafted="opened.action.isDrafted"
            :draft="shownDraft"
            @close="closeForm"
        />
    </template>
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
