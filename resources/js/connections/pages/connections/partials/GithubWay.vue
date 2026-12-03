<script setup lang="ts">
import CenteredState from "@library/CenteredState";
import Icon from "@library/Icon";
import OutcomeMark from "@library/OutcomeMark";
import OutcomeText from "@library/OutcomeText";
import AccountConnectChoices from "@library/AccountConnectChoices";
import Stack from "@library/Stack";
import TextLink from "@library/TextLink";
import type { RepositoryAccountData } from "@library/CoreTypes";
import type { RepositoryData } from "@generated/types/connections";
import RepositoryPicker from "./RepositoryPicker.vue";

/**
 * Choose a GitHub repo's screen: the repositories of the connected account to pick one from, or the two ways to
 * connect GitHub.
 */
defineProps<{ account: RepositoryAccountData }>();
const chosen = defineModel<RepositoryData | null>({ required: true });
</script>

<template>
    <template v-if="account.isConnected">
        <Stack gap="tight" class="min-h-0 flex-1" data-github-way>
            <div class="flex flex-wrap items-baseline justify-between gap-2 text-small">
                <p class="text-text-3" data-github-connected>Connected to GitHub as {{ account.login }}</p>
                <template v-if="account.connectHref">
                    <TextLink :href="account.connectHref">Go to Integrations</TextLink>
                </template>
            </div>
            <RepositoryPicker v-model="chosen" />
        </Stack>
    </template>
    <template v-else-if="account.tokenAddress && account.handoverAddress">
        <Stack gap="wide" data-github-way>
            <h3 class="font-semibold">Connect GitHub</h3>
            <AccountConnectChoices service="GitHub" :token-address="account.tokenAddress"
                :handover-address="account.handoverAddress" />
        </Stack>
    </template>
    <template v-else>
        <CenteredState data-github-way>
            <OutcomeMark tone="quiet"><Icon name="github" :size="18" /></OutcomeMark>
            <h3 class="font-semibold">GitHub is not available</h3>
            <OutcomeText>Connecting GitHub is switched off on this journal. Link a folder with Connect using CLI.</OutcomeText>
        </CenteredState>
    </template>
</template>
