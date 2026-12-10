<script setup lang="ts">
import Button from "@components/button/Button.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import Icon from "@components/icon/Icon.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import AccountConnectChoices from "@components/form/AccountConnectChoices.vue";
import Stack from "@components/layout/Stack.vue";
import TextLink from "@components/Text/TextLink.vue";
import { useAppContext } from "@shared/appContext";
import type { RepositoryAccountData } from "@shared/CoreTypes";
import type { RepositoryData } from "@generated/types/connections";
import RepositoryPicker from "./RepositoryPicker.vue";

/**
 * Choose a GitHub repo's screen: the repositories of the connected account to pick one from, or the two ways to
 * connect GitHub under its own heading, which a page that names the step itself replaces with its heading slot.
 */
defineProps<{ account: RepositoryAccountData }>();
const emit = defineEmits<{ cli: [] }>();
const selected = defineModel<RepositoryData | null>({ required: true });
const { installation } = useAppContext();
</script>

<template>
    <template v-if="account.isConnected">
        <Stack gap="tight" class="min-h-0 flex-1" data-github-way>
            <div class="flex flex-wrap items-baseline justify-between gap-2 text-small">
                <p class="text-text-3" data-github-connected>Your repositories on GitHub as {{ account.login }}</p>
                <template v-if="account.connectHref">
                    <TextLink :href="account.connectHref">Go to Integrations</TextLink>
                </template>
            </div>
            <RepositoryPicker v-model="selected" :connect-href="account.connectHref" />
        </Stack>
    </template>
    <template v-else-if="account.tokenAddress">
        <Stack gap="wide" data-github-way>
            <slot name="heading" />
            <template v-if="!$slots.heading">
                <div class="flex items-center gap-2">
                    <Icon name="github" :size="18" />
                    <h3 class="font-semibold">Connect GitHub to see your repositories</h3>
                </div>
            </template>
            <AccountConnectChoices service="GitHub"
                token-help-address="https://github.com/settings/personal-access-tokens/new" :token-address="account.tokenAddress"
                :handover-address="account.handoverAddress" :sign-in-address="account.signInAddress"
                :sign-in-poll-address="account.signInPollAddress"
                :sign-in-cancel-address="account.signInCancelAddress" :local-cli-address="account.localCliAddress" />
        </Stack>
    </template>
    <template v-else>
        <CenteredState data-github-way>
            <OutcomeMark tone="quiet"><Icon name="github" :size="18" /></OutcomeMark>
            <h3 class="font-semibold">GitHub is not available</h3>
            <OutcomeText>Link a folder from your machine instead.</OutcomeText>
            <Button v-if="installation.isHosted" variant="primary" @click="emit('cli')">Connect using CLI</Button>
        </CenteredState>
    </template>
</template>
