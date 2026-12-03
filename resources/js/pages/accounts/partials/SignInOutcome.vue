<script setup lang="ts">
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import { useAppContext } from "@shared/appContext";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { SignInAttemptData, SignInMethodData } from "@generated/types/accounts";
import Spinner from "@components/feedback/Spinner.vue";
import ChosenSignIn from "./ChosenSignIn.vue";
import { completedTitle, endedMessage } from "../../../profiles/signIn";
import HintText from "@components/Text/HintText.vue";

const { driverLabel } = useAppContext();

/**
 * The wizard's third step: the check while the journal proves the sign-in, then the account added, the account that
 * was already there, or what went wrong in the attempt's own sentence. The done mark is blue, every other mark grey.
 */
defineProps<{
    driver: string;
    method: SignInMethodData;
    attempt: SignInAttemptData;
    accountName: string | null;
    accountIdentity: string | null;
}>();
</script>

<template>
    <ChosenSignIn :driver="driver" :method="method" />
    <CenteredState role="status">
        <SwitchCase :value="attempt.status">
            <template #checking>
                <Spinner large class="text-brand" />
                <h4 class="mt-1 font-semibold text-card text-text">
                    Checking the sign-in with {{ driverLabel(driver) }}…
                </h4>
                <OutcomeText>
                    This usually takes a few seconds. You can close this window: the account appears in the list when it
                    is ready.
                </OutcomeText>
            </template>
            <template #complete>
                <OutcomeMark tone="success" data-mark="done">✓</OutcomeMark>
                <h4 class="mt-1 font-semibold text-card text-text">
                    {{ completedTitle(attempt) }}
                </h4>
                <OutcomeText>
                    <b class="font-medium [overflow-wrap:anywhere] text-text">{{
                        accountName ?? driverLabel(driver)
                    }}</b>
                    is saved as a {{ driverLabel(driver) }} account.
                </OutcomeText>
                <template v-if="accountIdentity !== null && accountIdentity !== accountName">
                    <HintText>Signed in as {{ accountIdentity }}.</HintText>
                </template>
            </template>
            <template #already_added>
                <OutcomeMark tone="quiet" data-mark="grey">=</OutcomeMark>
                <h4 class="mt-1 font-semibold text-card text-text">
                    {{ endedMessage(attempt) }}
                </h4>
                <OutcomeText>
                    <template v-if="accountName !== null">
                        It is
                        <b class="font-medium [overflow-wrap:anywhere] text-text">{{ accountName }}</b>
                        in the list.
                    </template>
                    To renew it, choose Sign in again on the account.
                </OutcomeText>
            </template>
            <template #default>
                <OutcomeMark tone="quiet" data-mark="grey">!</OutcomeMark>
                <h4 class="mt-1 font-semibold text-card text-text">
                    {{ endedMessage(attempt) }}
                </h4>
                <OutcomeText>
                    {{
                        method.isSecret
                            ? `Nothing was saved. Start again with another ${method.title.toLowerCase()}, or choose another way to sign in.`
                            : "Nothing was saved. Start again for a new sign-in page, or choose another way to sign in."
                    }}
                </OutcomeText>
            </template>
        </SwitchCase>
    </CenteredState>
</template>
