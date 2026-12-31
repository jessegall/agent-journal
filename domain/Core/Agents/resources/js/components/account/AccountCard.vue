<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ReportAge from "@components/feedback/ReportAge.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import UsageLimits from "@components/feedback/UsageLimits.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { translate } from "@shared/translate";
import { provideMenuCapability } from "@shared/menuActions";
import { splitMark } from "@shared/menuTarget";
import { useMenuTarget } from "@shared/useContextMenu";
import { useNow } from "@shared/useNow";
import { accountCard } from "../../menuActions";
import AccountAtWork from "./AccountAtWork.vue";
import AccountAudience from "./AccountAudience.vue";
import AccountName from "./AccountName.vue";
import type { AccountCardData } from "@generated/types/agents";

/**
 * An account's limits or what keeps it from being used, the agents at work on it and who may use it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    account: AccountCardData;
    isMarked?: boolean;
}>();

// ----------[ State ]----------

const name = useTemplateRef<InstanceType<typeof AccountName>>("name");

// ----------[ Composables ]----------

const now = useNow();

const cardMenu = useMenuTarget(() => ({
    ...splitMark(props.account.contextMenu?.mark ?? ""),
    capabilities: [provideMenuCapability(accountCard, { rename: () => void name.value?.rename() })],
}));

// ----------[ Computed ]----------

const isBusy = computed(() => props.account.busy !== null && new Date(props.account.busy.until) > now.value);
</script>

<template>
    <article
        class="relative row-span-3 grid min-w-0 grid-rows-subgrid gap-3.5 rounded-[12px] border bg-bg p-3.5 transition-colors duration-500"
        :class="isMarked ? 'border-text-3' : 'border-border'"
        :aria-label="account.name"
        :data-context-menu="cardMenu.mark"
        data-account-card
    >
        <header class="flex min-w-0 items-start gap-2.5">
            <AccountName ref="name" :account="account">
                <template #mark><DriverMark :mark="account.mark" class="mr-1 flex-none" /></template>
                <template v-if="account.contextMenu">
                    <ItemMenuButton class="relative ml-auto" :mark="cardMenu.mark" :subject="account.name" />
                </template>
                <template #aside>
                    <template v-if="isBusy && account.busy">
                        <StateBadge :label="account.busy.label" tone="warn" class="flex-none" />
                    </template>
                    <template v-else-if="account.accountLimits && !account.signIn">
                        <ReportAge :reported-at="account.accountLimits.reportedAt" />
                    </template>
                </template>
            </AccountName>
        </header>
        <div class="min-w-0">
            <template v-if="account.signIn">
                <div class="flex min-w-0 items-center justify-between gap-2" data-account-sign-in>
                    <StateBadge
                        :label="account.signIn.label"
                        :tone="account.signIn.tone"
                        :spins="account.signIn.tone === 'busy'"
                    />
                    <template v-if="account.signIn.action">
                        <PageActionButton :action="account.signIn.action" />
                    </template>
                </div>
            </template>
            <template v-else-if="account.accountLimits">
                <UsageLimits :usage="account.accountLimits" hides-report-age />
            </template>
            <template v-else>
                <p class="m-0 text-small text-text-3">{{ translate("agents.frontend.account_card.no_limits") }}</p>
            </template>
        </div>
        <div class="grid content-start gap-2 border-t border-line pt-3">
            <AccountAtWork :agents="account.agents" />
            <AccountAudience :audience="account.audience" :sharing="account.sharing" />
        </div>
    </article>
</template>
