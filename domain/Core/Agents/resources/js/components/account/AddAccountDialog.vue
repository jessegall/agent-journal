<script setup lang="ts">
import { ref } from "vue";
import StepDialogFrame from "@components/dialog/StepDialogFrame.vue";
import AccountSignIn from "./AccountSignIn.vue";
import type { AddAccountDialog as AddAccountValues } from "@generated/types/agents";

/**
 * Signing in to a new account, or to one again, with how far it is beside the title.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: Required<AddAccountValues>;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const progress = ref({ step: 1, count: 3 });
</script>

<template>
    <StepDialogFrame
        :title="content?.form.title"
        :progress="content?.form.isRenewal ? null : progress"
        step-key="sign-in"
    >
        <template v-if="content">
            <AccountSignIn
                :dialog="content.form"
                :logins="content.logins"
                :connected-accounts="content.connectedAccounts"
                @step="(step, count) => (progress = { step, count })"
                @done="emit('close')"
            />
        </template>
    </StepDialogFrame>
</template>
