<script setup lang="ts">
import WaitingState from "@components/feedback/WaitingState.vue";
import { computed, watch } from "vue";
import { useAppearance } from "@shared/useAppearance";
import { replaceWithSite } from "@shared/externalSite";
import OutcomeNotice from "../../components/feedback/OutcomeNotice.vue";
import { loginWaitText } from "../../components/account/loginWaitText";
import type { AccountSignInPage } from "@generated/types/agents";

/**
 * The tab of a sign-in: a spinner until the provider's sign-in address is known, then that page; why it failed when it
 * did.
 */

// ----------[ Setup ]----------

const props = defineProps<AccountSignInPage>();

// ----------[ Computed ]----------

const waitingText = computed(() => loginWaitText(props.accountLogins[0], props, props.openingText));

// ----------[ Watchers ]----------

watch(() => props.accountLogins[0]?.challengeUrl, openSignInPage, { immediate: true });

// ----------[ Lifecycle ]----------

useAppearance();

// ----------[ Methods ]----------

function openSignInPage(address: string | null | undefined): void {
    if (address) replaceWithSite(address);
}
</script>

<template>
    <main class="grid min-h-dvh place-items-center bg-bg p-6 text-text">
        <template v-if="accountLogins[0]?.status === 'failed'">
            <OutcomeNotice tone="danger" role="alert" :title="failedTitle">
                {{ accountLogins[0]?.failure }}
            </OutcomeNotice>
        </template>
        <template v-else>
            <WaitingState :text="waitingText" data-opening />
        </template>
    </main>
</template>
