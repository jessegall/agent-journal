<script setup lang="ts">
import OutcomeNotice from "../feedback/OutcomeNotice.vue";
import Field from "@components/form/Field.vue";
import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * The end of adding an account: what was connected, and the account's name to change once it is known.
 */

// ----------[ Setup ]----------

defineProps<{
    dialog: AddAccountDialogData;
    providerLabel?: string;
    isNamed: boolean;
    error?: string;
}>();

const emit = defineEmits<{
    finish: [];
}>();

const name = defineModel<string>({ required: true });
</script>

<template>
    <div class="flex flex-1 flex-col px-4 py-3.5">
        <OutcomeNotice tone="success" role="status" :title="dialog.connectedTitle">
            <b class="font-medium [overflow-wrap:anywhere] text-text">{{ providerLabel }}</b>
            <template v-if="isNamed" #after>
                <form class="mt-3 w-full max-w-xs text-left" data-account-name @submit.prevent="emit('finish')">
                    <Field v-model="name" :label="dialog.nameLabel" :error="error" />
                </form>
            </template>
        </OutcomeNotice>
    </div>
</template>
