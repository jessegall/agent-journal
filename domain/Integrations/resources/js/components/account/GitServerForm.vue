<script setup lang="ts">
import SignInForm from "@components/form/SignInForm.vue";
import type { SignInFormData } from "@generated/types/core";
import { useDialog } from "@shared/useDialog";

/**
 * Connects a Git server with the address of a repository there, a user name and a key.
 */

// ----------[ Setup ]----------

defineProps<{
    signInForm: SignInFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const dialog = useDialog();
</script>

<template>
    <div class="p-4" data-git-server-form>
        <SignInForm :form="signInForm" cancelable @cancel="dialog.close" @done="dialog.close" />
    </div>
</template>
