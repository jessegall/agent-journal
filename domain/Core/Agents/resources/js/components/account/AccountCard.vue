<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import UsageLimits from "@components/feedback/UsageLimits.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import IconTile from "@components/icon/IconTile.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { translate } from "@shared/translate";
import { provideMenuCapability } from "@shared/menuActions";
import { splitMark } from "@shared/menuTarget";
import { useMenuTarget } from "@shared/useContextMenu";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import { accountCard } from "../../menuActions";
import AccountAgents from "./AccountAgents.vue";
import CardFact from "@components/display/CardFact.vue";
import AccountName from "./AccountName.vue";
import type { AccountCardData } from "@generated/types/agents";

/**
 * The account's limits, agents and usage, with name and sharing controls for its owner.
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

// ----------[ Computed ]----------

const sharing = computed(() => props.account.sharing);
</script>

<template>
    <article
        class="relative row-span-3 grid min-w-0 grid-rows-subgrid gap-3.5 rounded-[12px] border bg-bg p-3.5 transition-colors duration-500"
        :class="isMarked ? 'border-text-3' : 'border-border'"
        :aria-label="account.name"
        :data-context-menu="cardMenu.mark"
        data-account-card
    >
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
            <CardFact :label="translate('agents.frontend.account_card.models')" :title="account.models">
                {{ account.models }}
            </CardFact>
            <CardFact :label="translate('agents.frontend.account_card.this_week')">
                {{ account.weeklyTokens }}
            </CardFact>
            <template v-if="!sharing">
                <CardFact :label="translate('agents.frontend.account_card.available_to')" :title="account.audience">
                    {{ account.audience }}
                </CardFact>
            </template>
            <template v-if="sharing">
                <div class="mt-2 grid gap-1 border-t border-line pt-2" data-account-sharing>
                    <ReaderSettingSelect :setting="sharing.everyone" data-account-everyone />
                    <template v-if="!sharing.isForEveryone">
                        <template
                            v-for="user in sharing.users"
                            :key="user.choices[0].action.href ?? user.title"
                        >
                            <ReaderSettingSelect :setting="user" data-account-user />
                        </template>
                    </template>
                </div>
            </template>
        </div>
    </article>
</template>
