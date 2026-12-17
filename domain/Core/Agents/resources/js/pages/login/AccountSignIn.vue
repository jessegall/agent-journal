<script setup lang="ts">
import { watch } from "vue";
import { useAppearance } from "@/composables/useAppearance";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Spinner from "@components/feedback/Spinner.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import OutcomeNotice from "../../components/feedback/OutcomeNotice.vue";
import type { AccountSignInPage } from "@generated/types/agents";

/**
 * The tab of a sign-in: a spinner until the provider's sign-in address is known, then that page; why it failed when it
 * did.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<AccountSignInPage>>();

// ----------[ Composables ]----------

useAppearance();

// ----------[ Watchers ]----------

watch(() => props.accountLogins[0]?.challengeUrl, openSignInPage, { immediate: true });

// ----------[ Methods ]----------

function openSignInPage(address: string | null | undefined): void {
    if (address) window.location.replace(address);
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
            <CenteredState class="text-center" role="status" data-opening>
                <Spinner size="lg" class="text-brand" />
                <OutcomeText>{{ openingText }}</OutcomeText>
            </CenteredState>
        </template>
    </main>
</template>
