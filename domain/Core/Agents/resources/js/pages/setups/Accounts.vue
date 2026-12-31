<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import AccountSignIn from "../../components/account/AccountSignIn.vue";
import type { AccountsSetupPage } from "@generated/types/agents";

/**
 * The setup's step that asks which program agents run: a press on one signs in, and the setup goes on once it did.
 */

// ----------[ Setup ]----------

const props = defineProps<AccountsSetupPage>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <AccountSignIn
            as-cards
            :dialog="addAccount"
            :logins="accountLogins"
            :connected-accounts="connectedAccounts"
            @done="router.visit(props.nextHref)"
        />
    </SetupStepPageLayout>
</template>
