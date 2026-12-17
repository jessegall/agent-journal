<script setup lang="ts">
import { computed, ref } from "vue";
import TickedList from "@components/list/TickedList.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import AccountSignIn from "../../components/account/AccountSignIn.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { AccountsSetupPage } from "@generated/types/agents";

/**
 * The setup's accounts step: signing in to an account, and once one is connected, the accounts with a tick and the way on.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<AccountsSetupPage>>();

const IS_FOLLOWING = props.accountLogins.some(({ status }) => status === "starting" || status === "waiting");

// ----------[ State ]----------

const isSigningIn = ref(props.accounts.length === 0 || IS_FOLLOWING);

// ----------[ Computed ]----------

const connected = computed(() =>
    props.accounts.map((account) => ({ name: account.name, line: `${account.program} · ${props.connectedState}` })),
);
</script>

<template>
    <template v-if="isSigningIn">
        <SetupStepPageLayout :header="header" :layout="layout">
            <template #header>
                <GhostButton size="small" :href="nextHref" data-setup-skip>{{ skipLabel }}</GhostButton>
            </template>
            <AccountSignIn
                class="rounded-card border border-border"
                :dialog="addAccount"
                :logins="accountLogins"
                :connected-accounts="connectedAccounts"
                @done="isSigningIn = false"
            />
        </SetupStepPageLayout>
    </template>
    <template v-else>
        <SetupStepPageLayout :header="header" :layout="connectedLayout">
            <TickedList :items="connected" data-connected-accounts />
            <template #actions>
                <GhostButton data-another-account @click="isSigningIn = true">{{ anotherLabel }}</GhostButton>
                <PrimaryButton :href="nextHref" data-setup-continue>{{ continueLabel }}</PrimaryButton>
            </template>
        </SetupStepPageLayout>
    </template>
</template>
