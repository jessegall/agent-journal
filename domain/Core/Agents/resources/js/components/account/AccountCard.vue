<script setup lang="ts">
import { useTemplateRef } from "vue";
import UsageLimits from "@components/feedback/UsageLimits.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import IconTile from "@components/icon/IconTile.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { translate } from "@shared/translate";
import { provideMenuCapability } from "@shared/menuActions";
import { splitMark, useMenuTarget } from "@shared/useContextMenu";
import { accountCard } from "../../menuActions";
import AccountAgents from "./AccountAgents.vue";
import AccountFact from "./AccountFact.vue";
import AccountName from "./AccountName.vue";
import type { AccountCardData } from "@generated/types/agents";

/**
 * One account with all there is to know of it: its subscription and limits, the agents on it, its models and the tokens of this
 * week. The card itself is no button.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    account: AccountCardData;
    isMarked?: boolean;
}>();

// ----------[ State ]----------

const name = useTemplateRef<InstanceType<typeof AccountName>>("name");

// ----------[ Composables ]----------

const cardMenu = useMenuTarget(() => ({
    ...splitMark(props.account.contextMenu?.mark ?? ""),
    capabilities: [provideMenuCapability(accountCard, { rename: () => void name.value?.rename() })],
}));
</script>

<template>
    <article
        class="row-span-3 grid min-w-0 grid-rows-subgrid gap-3.5 rounded-[12px] border bg-bg p-3.5 transition-colors duration-500"
        :class="isMarked ? 'border-text-3' : 'border-border'"
        :aria-label="account.name"
        :data-context-menu="cardMenu.mark"
        data-account-card
    >
        <header class="flex min-w-0 items-center gap-2.5">
            <IconTile><DriverMark :mark="account.mark" /></IconTile>
            <AccountName ref="name" :account="account">
                <ItemMenuButton :mark="cardMenu.mark" :subject="account.name" />
            </AccountName>
            <span class="flex-none self-start pt-1.25 text-small text-text-3">{{ account.state }}</span>
        </header>
        <div class="min-w-0">
            <template v-if="account.accountLimits">
                <UsageLimits :usage="account.accountLimits" />
            </template>
            <template v-else>
                <p class="m-0 text-small text-text-3">{{ translate("agents.frontend.account_card.no_limits") }}</p>
            </template>
        </div>
        <div class="grid content-start border-t border-line pt-2">
            <AccountAgents :agents="account.agents" :mark="account.mark" />
            <AccountFact :label="translate('agents.frontend.account_card.models')" :title="account.models">
                {{ account.models }}
            </AccountFact>
            <AccountFact :label="translate('agents.frontend.account_card.available_to')" :title="account.audience">
                {{ account.audience }}
            </AccountFact>
            <AccountFact :label="translate('agents.frontend.account_card.this_week')">
                {{ account.weeklyTokens }}
            </AccountFact>
        </div>
    </article>
</template>
