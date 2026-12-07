<script setup lang="ts">
import ItemAction from "@domain/chat/components/button/ItemAction.vue";
import Icon from "@components/icon/Icon.vue";
import HintText from "@components/Text/HintText.vue";
import AddAccountWizard from "@components/addAccount/AddAccountWizard.vue";
import type { AccountListData } from "@generated/types/accounts";
import type { WizardRequest } from "@components/addAccount/signIn";
import { router, usePage } from "@inertiajs/vue3";
import { ref } from "vue";

/**
 * The account row of a new chat while no account is signed in: a button in the account picker's own look that opens
 * the add-account wizard over the form. The wizard stays open when the new account becomes available in the picker.
 */
defineProps<{ disabled: boolean; showTrigger: boolean }>();
const emit = defineEmits<{ added: [accountId: string] }>();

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

function close(ending: string, accountId?: string): void {
    request.value = null;

    if (ending === "closed" && accountId !== undefined) {
        emit("added", accountId);
    }
}
</script>

<template>
    <template v-if="showTrigger">
        <ItemAction
            appearance="card"
            aria-haspopup="dialog"
            :disabled="disabled || isLoading"
            class="gap-2.5 hover:border-border-3"
            data-add-account
            @click="open"
        >
            <Icon name="plus" :size="14" />
            <span class="min-w-0 flex-1 truncate text-small text-text">Add an account</span>
        </ItemAction>
    </template>
    <template v-if="loadFailed">
        <HintText role="status">Could not open Add account. Try again.</HintText>
    </template>
    <template v-if="request && page.props.addAccountForm">
        <AddAccountWizard
            account-form-prop="addAccountForm"
            :request="request"
            :methods="page.props.addAccountForm.methods"
            :attempts="page.props.addAccountForm.attempts"
            :records="page.props.addAccountForm.records"
            @close="close"
        />
    </template>
</template>
