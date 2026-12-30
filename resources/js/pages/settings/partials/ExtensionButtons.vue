<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import ActionForms from "@components/dialog/ActionForms.vue";
import type { ExtensionActionsData } from "@/generated/types/core";

/**
 * The buttons of one extension and the dialogs they open; pressing one reads its counts again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    actions: ExtensionActionsData;
    reloads: string;
    ghostsDanger?: boolean;
}>();

// ----------[ Methods ]----------

function countAgain(): void {
    router.reload({ only: [props.reloads] });
}
</script>

<template>
    <ActionForms :forms="actions.forms">
        <template v-for="button in actions.buttons" :key="button.key ?? button.label">
            <span @click.capture="countAgain">
                <PageActionButton
                    :action="button"
                    :is-outlined="!ghostsDanger"
                    :is-ghost="ghostsDanger && button.isDangerous"
                />
            </span>
        </template>
    </ActionForms>
</template>
