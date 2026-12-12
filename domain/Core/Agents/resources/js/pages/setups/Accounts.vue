<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import TickedList from "@components/list/TickedList.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import AccountSignIn from "../../components/addAccount/AccountSignIn.vue";
import type { AccountsSetupPage } from "@generated/types/agents";

/**
 * The setup's accounts step: signing in to an account, and once one is connected, the accounts with a tick and the way on.
 */
const props = defineProps<Required<AccountsSetupPage>>();

const isFollowing = props.accountLogins.some(({ status }) => status === "starting" || status === "waiting");
const isSigningIn = ref(props.accounts.length === 0 || isFollowing);
const accountNames = computed(() => props.accounts.map((account) => account.name));
</script>

<template>
    <template v-if="isSigningIn">
        <SetupStepPageLayout :header="header" :layout="layout">
            <template #header>
                <Button variant="ghost" size="sm" :href="nextHref" data-setup-skip>{{ skipLabel }}</Button>
            </template>
            <AccountSignIn
                class="rounded-card border border-border"
                :dialog="addAccount"
                :logins="accountLogins"
                @done="isSigningIn = false"
            />
        </SetupStepPageLayout>
    </template>
    <template v-else>
        <SetupStepPageLayout :header="header" :layout="connectedLayout">
            <TickedList :names="accountNames" data-connected-accounts>
                <template #detail="{ index }">{{ accounts[index]?.program }} · {{ connectedState }}</template>
            </TickedList>
            <template #actions>
                <Button variant="ghost" data-another-account @click="isSigningIn = true">{{ anotherLabel }}</Button>
                <Button variant="primary" :href="nextHref" data-setup-continue>{{ continueLabel }}</Button>
            </template>
        </SetupStepPageLayout>
    </template>
</template>
