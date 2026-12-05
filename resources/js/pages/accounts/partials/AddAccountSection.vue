<script setup lang="ts">
import type { AccountListData } from "@generated/types/accounts";
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import { accounts } from "@generated/routes/accounts";
import AddAccountWizard from "../../../profiles/components/addAccount/AddAccountWizard.vue";
import type { WizardRequest } from "../../../profiles/signIn";

/**
 * The Accounts layout's Add account action: the add-account wizard, open at once over the list, which goes back to
 * the plain list when it closes. An address that names an account to sign in again opens on that account's renewal.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ addForm: AccountListData; renewed?: string }>();

const request = ref<WizardRequest | null>(firstRequest());

function firstRequest(): WizardRequest {
    const renewed = props.addForm.records.find((item) => item.id === props.renewed);

    return renewed === undefined ? { kind: "new" } : { kind: "again", driver: renewed.driver, accountId: renewed.id };
}

function close(): void {
    request.value = null;
    router.visit(accounts().url);
}
</script>

<template>
    <AddAccountWizard
        :request="request"
        :methods="addForm.methods"
        :attempts="addForm.attempts"
        :records="addForm.records"
        @close="close"
    />
</template>
