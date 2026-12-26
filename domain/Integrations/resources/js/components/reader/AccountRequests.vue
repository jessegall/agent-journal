<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import TitledLine from "@components/text/TitledLine.vue";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { AccountChatsData } from "@generated/types/integrations";
import DecisionAnswers from "../DecisionAnswers.vue";
import OverviewLine from "./OverviewLine.vue";
import OverviewSection from "./OverviewSection.vue";

/**
 * What others ask of an account, with the answers, and what they reach with it, which its user takes back here.
 */

// ----------[ Setup ]----------

defineProps<{
    chats: AccountChatsData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <template v-if="chats.requests.length > 0">
        <OverviewSection
            :title="translate('integrations.frontend.overview.asked_for')"
            :count="chats.requests.length"
            data-account-requests
        >
            <template v-for="request in chats.requests" :key="request.key">
                <li class="flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-line px-6 py-2.5">
                    <TitledLine
                        :title="request.repository.repository"
                        :line="request.line"
                        class="min-w-48 flex-1 text-body wrap-anywhere text-text"
                    />
                    <DecisionAnswers :answers="request.repository.answers" has-main />
                </li>
            </template>
        </OverviewSection>
    </template>
    <template v-if="chats.grants.length > 0">
        <OverviewSection
            :title="translate('integrations.frontend.overview.used_by_others')"
            :count="chats.grants.length"
            data-account-grants
        >
            <template v-for="grant in chats.grants" :key="grant.key">
                <OverviewLine :name="grant.name">
                    <p class="m-0 truncate text-small text-text-3">{{ grant.line }}</p>
                    <template #end>
                        <SecondaryButton size="small" data-stop-grant @click="choose(grant.stop)">
                            {{ grant.stop.label }}
                        </SecondaryButton>
                    </template>
                </OverviewLine>
            </template>
        </OverviewSection>
    </template>
</template>
