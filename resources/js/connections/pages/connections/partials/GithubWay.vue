<script setup lang="ts">
import Button from "@library/Button";
import CenteredState from "@library/CenteredState";
import Icon from "@library/Icon";
import OutcomeMark from "@library/OutcomeMark";
import OutcomeText from "@library/OutcomeText";
import SecretTokenForm from "@library/SecretTokenForm";
import type { RepositoryAccountData } from "@library/CoreTypes";

/**
 * Choose a GitHub repo's screen: the connected login with what comes next, or the way to connect GitHub.
 */
defineProps<{ account: RepositoryAccountData }>();
</script>

<template>
    <CenteredState data-github-way>
        <OutcomeMark tone="quiet"><Icon name="github" :size="18" /></OutcomeMark>
        <template v-if="account.isConnected">
            <h3 class="font-semibold" data-github-connected>GitHub is connected as {{ account.login }}</h3>
            <OutcomeText>
                Choosing one of its repositories here comes next. Until then, link a folder with Connect using CLI.
            </OutcomeText>
            <template v-if="account.connectHref">
                <Button :href="account.connectHref" data-github-repositories-link>See its repositories</Button>
            </template>
        </template>
        <template v-else-if="account.tokenAddress">
            <h3 class="font-semibold">Connect GitHub</h3>
            <OutcomeText>
                Paste a GitHub token, or what gh auth token prints on a computer where the GitHub CLI is signed in.
            </OutcomeText>
            <SecretTokenForm :address="account.tokenAddress" label="GitHub token" send-label="Connect GitHub" />
        </template>
        <template v-else>
            <h3 class="font-semibold">GitHub is not available</h3>
            <OutcomeText>Connecting GitHub is switched off on this journal. Link a folder with Connect using CLI.</OutcomeText>
        </template>
    </CenteredState>
</template>
