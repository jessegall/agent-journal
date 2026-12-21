<script setup lang="ts">
import { onUnmounted, useTemplateRef } from "vue";
import UsageLimits from "@components/feedback/UsageLimits.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import IconTile from "@components/icon/IconTile.vue";
import BaseButton from "@components/button/BaseButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { translate } from "@shared/translate";
import { provideMenuCapability } from "@shared/menuActions";
import { splitMark, useMenuTarget } from "@shared/useContextMenu";
import { useDialog } from "@shared/useDialog";
import { useHostedActions } from "@shared/usePageActions";
import { accountCard } from "../../menuActions";
import AccountAgents from "./AccountAgents.vue";
import AccountFact from "./AccountFact.vue";
import AccountName from "./AccountName.vue";
import type { AccountCardData } from "@generated/types/agents";

/**
 * One account with all there is to know of it: its subscription and limits, the agents on it, its models and the tokens of this
 * week. A press
 * anywhere on it opens its settings, for its owner.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    account: AccountCardData;
    isMarked?: boolean;
}>();

// ----------[ State ]----------

const name = useTemplateRef<InstanceType<typeof AccountName>>("name");

// ----------[ Composables ]----------

const { choose } = useHostedActions();
const { opened, close } = useDialog();

const cardMenu = useMenuTarget(() => ({
    ...splitMark(props.account.contextMenu?.mark ?? ""),
    capabilities: [provideMenuCapability(accountCard, { rename: () => void name.value?.rename() })],
}));

// ----------[ Lifecycle ]----------

onUnmounted(closeOwnDialog);

// ----------[ Methods ]----------

/** Closes the dialog about this account once the account is gone. */
function closeOwnDialog(): void {
    if (opened.value?.reference.recordId === props.account.id) close();
}
</script>

<template>
    <article
        class="relative row-span-3 grid min-w-0 grid-rows-subgrid gap-3.5 rounded-[12px] border bg-bg p-3.5 transition-colors duration-500"
        :class="[isMarked ? 'border-text-3' : 'border-border', { 'hover:border-border-3': account.settings }]"
        :aria-label="account.name"
        :data-context-menu="cardMenu.mark"
        data-account-card
    >
        <template v-if="account.settings">
            <BaseButton
                class="absolute inset-0 rounded-[12px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                :aria-label="translate('agents.frontend.account_card.settings', { name: account.name })"
                data-account-open
                @click="choose(account.settings)"
            />
        </template>
        <header class="flex min-w-0 items-center gap-2.5">
            <IconTile><DriverMark :mark="account.mark" /></IconTile>
            <AccountName ref="name" :account="account">
                <template v-if="account.contextMenu">
                    <ItemMenuButton class="relative" :mark="cardMenu.mark" :subject="account.name" />
                </template>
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
