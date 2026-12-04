<script setup lang="ts">
import RowAction from "@components/button/RowAction.vue";
import Icon from "@components/icon/Icon.vue";
import HintText from "@components/Text/HintText.vue";
import AddAccountWizard from "@/pages/accounts/partials/AddAccountWizard.vue";
import type { WizardRequest } from "@/profiles/signIn";
import type { AccountListData } from "@generated/types/accounts";
import { router, usePage } from "@inertiajs/vue3";
import { ref } from "vue";

/**
 * The account row of a new chat while no account is signed in: a button in the account picker's own look that opens
 * the add-account wizard over the form, its form read only when it opens; closing it reads the page again, so a new
 * account shows in the picker.
 */
defineProps<{ disabled: boolean }>();

const page = usePage<{ addAccountForm?: AccountListData }>();
const request = ref<WizardRequest | null>(null);
const isLoading = ref(false);
const loadFailed = ref(false);

function refuseOpen(): false {
    loadFailed.value = true;

    return false;
}

function open(): void {
    isLoading.value = true;
    loadFailed.value = false;
    router.reload({
        only: ["addAccountForm"],
        preserveErrors: true,
        onSuccess: () => {
            request.value = { kind: "new" };
        },
        onError: refuseOpen,
        onNetworkError: refuseOpen,
        onFinish: () => {
            isLoading.value = false;
        },
    });
}

function close(): void {
    request.value = null;
    router.reload({ preserveErrors: true });
}
</script>

<template>
    <RowAction
        appearance="card"
        aria-haspopup="dialog"
        :disabled="disabled || isLoading"
        class="gap-2.5 hover:border-border-3"
        data-add-account
        @click="open"
    >
        <Icon name="plus" :size="14" />
        <span class="min-w-0 flex-1 truncate text-small text-text">Add an account</span>
    </RowAction>
    <template v-if="loadFailed">
        <HintText role="status">Could not open Add account. Try again.</HintText>
    </template>
    <template v-if="request && page.props.addAccountForm">
        <AddAccountWizard
            :request="request"
            :methods="page.props.addAccountForm.methods"
            :attempts="page.props.addAccountForm.attempts"
            :rows="page.props.addAccountForm.rows"
            @close="close"
        />
    </template>
</template>
