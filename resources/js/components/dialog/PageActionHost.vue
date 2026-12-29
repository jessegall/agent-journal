<script setup lang="ts">
import { useProp } from "@inertiajs/vue3";
import { computed, onUnmounted, ref, shallowRef, watch } from "vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import CreationDialog from "@components/dialog/CreationDialog.vue";
import DialogHost from "@components/dialog/DialogHost.vue";
import GhostButton from "@components/button/GhostButton.vue";
import DangerButton from "@components/button/DangerButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { useRouterMiddleware } from "@/framework/routerMiddleware";
import { providePageActions, type ChosenAction } from "@shared/usePageActions";
import type { DialogDraftData, PageActionData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * Runs every action drawn on the page inside it, such as from a header, a menu or an item: it asks to confirm one
 * that has it and opens the form the action was chosen with. Both close when the page's path changes, and stay drawn
 * while they close. A form that comes with its own dialog, not with the page, is drafted the same way: the dialog opens,
 * waits for its form and is given the draft.
 */

// ----------[ State ]----------

const shownPath = ref(window.location.pathname);
const shownAction = ref<PageActionData | null>(null);
const shownChoice = shallowRef<ChosenAction | null>(null);
const openedForms = ref(0);

// ----------[ Composables ]----------

const { pending, sending, opened, confirm, cancel, leavePage, closeForm } = providePageActions(draftProps);
const dialogDraft = useProp<DialogDraftData | null>("dialogDraft");

// ----------[ Computed ]----------

const pendingAction = computed(() => pending.value?.action ?? null);
const confirmButton = computed(() => (shownAction.value?.isDangerous ? DangerButton : PrimaryButton));
const shownDraft = computed(() => dialogDraft.value.value ?? null);

// ----------[ Watchers ]----------

watch(pendingAction, keepShownAction);
watch(opened, keepShownChoice);

// ----------[ Lifecycle ]----------

onUnmounted(useRouterMiddleware([{ handlers: () => ({ navigate: closeOnNewPath }) }]));

// ----------[ Methods ]----------

function draftProps(): Record<string, unknown> {
    return { isDrafted: true, draft: shownDraft.value };
}

function keepShownAction(action: PageActionData | null): void {
    if (action) shownAction.value = action;
}

function keepShownChoice(choice: ChosenAction | null): void {
    if (!choice?.form) return;

    shownChoice.value = choice;
    openedForms.value += 1;
}

function closeOnNewPath(): void {
    const path = window.location.pathname;

    if (path === shownPath.value) return;

    shownPath.value = path;
    leavePage();
    closeForm();
}
</script>

<template>
    <slot />
    <DialogHost />
    <template v-if="shownChoice?.form">
        <CreationDialog
            :key="openedForms"
            :open="opened !== null"
            :form="shownChoice.form"
            :is-drafted="shownChoice.action.isDrafted"
            :draft="shownDraft"
            @close="closeForm"
        />
    </template>
    <template v-if="shownAction">
        <AlertDialog
            :open="pendingAction !== null"
            :title="shownAction.confirm ?? shownAction.label"
            :description="shownAction.confirmLine"
            initial-focus="[data-action-cancel]"
            @close="cancel"
        >
            <template #footer>
                <GhostButton data-action-cancel :disabled="sending !== null" @click="cancel">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
                <component :is="confirmButton" data-action-confirm :pending="sending !== null" @click="confirm">
                    {{ shownAction.confirmLabel ?? shownAction.label }}
                </component>
            </template>
        </AlertDialog>
    </template>
</template>
