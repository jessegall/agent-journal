<script setup lang="ts">
import Button from "@library/Button";
import CenteredState from "@library/CenteredState";
import Icon from "@library/Icon";
import OutcomeMark from "@library/OutcomeMark";
import OutcomeText from "@library/OutcomeText";
import AccountConnectChoices from "@library/AccountConnectChoices";
import Stack from "@library/Stack";
import type { RepositoryAccountData } from "@library/CoreTypes";

/**
 * Choose a GitHub repo's screen: the connected login with what comes next, or the two ways to connect GitHub.
 */
defineProps<{ account: RepositoryAccountData }>();
</script>

<template>
    <template v-if="account.isConnected">
        <CenteredState data-github-way>
            <OutcomeMark tone="quiet"><Icon name="github" :size="18" /></OutcomeMark>
            <h3 class="font-semibold" data-github-connected>GitHub is connected as {{ account.login }}</h3>
            <OutcomeText>
                Choosing one of its repositories here comes next. Until then, link a folder with Connect using CLI.
            </OutcomeText>
            <template v-if="account.connectHref">
                <Button :href="account.connectHref" data-github-repositories-link>See its repositories</Button>
            </template>
        </CenteredState>
    </template>
    <template v-else-if="account.tokenAddress && account.handoverAddress">
        <Stack gap="wide" data-github-way>
            <h3 class="font-semibold">Connect GitHub</h3>
            <AccountConnectChoices service="GitHub" :token-address="account.tokenAddress"
                :handover-address="account.handoverAddress" :reload-only="['githubAccount']" />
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
