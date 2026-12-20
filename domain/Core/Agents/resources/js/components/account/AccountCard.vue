<script setup lang="ts">
import UsageLimits from "@components/feedback/UsageLimits.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import IconTile from "@components/icon/IconTile.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { translate } from "@shared/translate";
import TextLink from "@components/text/TextLink.vue";
import AccountAgents from "./AccountAgents.vue";
import AccountFact from "./AccountFact.vue";
import type { AccountCardData } from "@generated/types/agents";

/**
 * One account with all there is to know of it: its subscription and limits, the agents on it, its models and the tokens of this
 * week. The card itself is no button.
 */

// ----------[ Setup ]----------

defineProps<{
    account: AccountCardData;
    isMarked?: boolean;
}>();
</script>

<template>
    <article
        class="row-span-3 grid min-w-0 grid-rows-subgrid gap-3.5 rounded-[12px] border bg-bg p-3.5 transition-colors duration-500"
        :class="isMarked ? 'border-text-3' : 'border-border'"
        :aria-label="account.name"
        :data-context-menu="account.contextMenu?.mark"
        data-account-card
    >
        <header class="flex min-w-0 items-center gap-2.5">
            <IconTile><DriverMark :mark="account.mark" /></IconTile>
            <div class="min-w-0 flex-1">
                <div class="flex h-7 min-w-0 items-center gap-1">
                    <h2 class="truncate text-empty font-semibold text-text">{{ account.name }}</h2>
                    <template v-if="account.contextMenu">
                        <ItemMenuButton :mark="account.contextMenu.mark" :subject="account.name" round />
                    </template>
                </div>
                <p class="truncate text-small text-text-3">{{ account.line }}</p>
            </div>
            <span class="flex-none self-start pt-1.25 text-small text-text-3">{{ account.state }}</span>
        </header>
        <div class="min-w-0">
            <template v-if="account.accountLimits">
                <UsageLimits :usage="account.accountLimits" />
            </template>
        </div>
        <div class="grid content-start border-t border-line pt-2">
            <AccountFact :label="translate('agents.frontend.account_card.agents')">
                <TextLink variant="quiet" :href="account.agents.href">{{ account.agents.label }}</TextLink>
            </AccountFact>
            <AccountFact :label="translate('agents.frontend.account_card.models')" :title="account.models">
                {{ account.models }}
            </AccountFact>
            <AccountFact :label="translate('agents.frontend.account_card.this_week')">
                {{ account.weeklyTokens }}
            </AccountFact>
            <template v-if="account.workingAgents.length > 0">
                <AccountAgents :account="account" />
            </template>
        </div>
    </article>
</template>
