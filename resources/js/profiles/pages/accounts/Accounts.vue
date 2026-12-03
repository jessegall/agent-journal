<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import DriverMark from "@library/DriverMark";
import ListPageLayout from "@library/ListPageLayout";
import ListPageRow from "@library/ListPageRow";
import type { ListPageItem, PageActionSet } from "@library/listPageConfig";
import StateBadge from "@library/StateBadge";
import UsageMeter from "@library/UsageMeter";
import { useAppContext } from "@library/appContext";
import { account as accountRoute, accounts as accountsRoute } from "@generated/routes/accounts";
import type { AccountRowData } from "@generated/types/accounts";
import type { AccountsPage } from "@library/CoreTypes";
import AddAccountPart from "./AddAccountPart.vue";
import AccountReader from "./partials/AccountReader.vue";
import { accountTypeOf, measuredWindowsOf, stateToneOf, stateWordOf, windowLabelOf } from "./partials/accountWords";

/**
 * The owner's accounts a page at a time: each with its driver, kind, usage and sign-in state; Add account opens the
 * sign-in beside the list, and choosing an account reads it there.
 */
const props = defineProps<{
    chosen: AccountsPage["chosen"];
    back: AccountsPage["back"];
    accounts: NonNullable<AccountsPage["accounts"]>;
    reader?: AccountsPage["reader"];
}>();
const { driverLabel } = useAppContext();


function detailOf(row: AccountRowData): string {
    const type = accountTypeOf(row.signIn.method, driverLabel(row.driver));

    return row.isStartDefault ? `${type} · default for new starts` : type;
}

function usageOf(row: AccountRowData): { value: number; tip: string } | null {
    const windows = measuredWindowsOf(row);
    if (windows.length === 0) return null;

    return {
        value: Math.max(...windows.map((window) => window.usedPercent ?? 0)),
        tip: windows
            .map((window) => `${windowLabelOf(window)} ${Math.round(window.usedPercent ?? 0)}% used`)
            .join(" · "),
    };
}

const adding = () => router.get(accountsRoute.url({ query: { add: "1" } }), {}, { preserveState: true });

/** The account's own address beside the list, keeping the list's page. */
function addressOf(row: AccountRowData): string {
    const kept = new URLSearchParams(window.location.search);
    kept.delete("add");
    kept.delete("usage_page");

    return accountRoute.url(row.id, { query: Object.fromEntries(kept) });
}

function rowOf(row: AccountRowData): ListPageItem {
    return { key: row.id, label: row.label, subline: detailOf(row), href: addressOf(row) };
}

const actions = computed<PageActionSet>(() => ({
    primary: { label: "Add account", run: adding },
    secondary: props.back ? [{ label: "Back to the accounts", icon: "back", href: props.back }] : [],
}));
</script>

<template>
    <ListPageLayout
        title="Accounts"
        :items="accounts.rows"
        :row-of="rowOf"
        :selected-key="chosen"
        :list-href="accountsRoute.url()"
        :is-reader-shown="Boolean(accounts.addForm || reader)"
        :actions="actions"
        :pager="{ page: accounts.page, lastPage: accounts.lastPage }"
        :empty="{ icon: 'account', title: 'No accounts yet', text: 'Agents run on an account. Add one so they can start work.' }"
        :start="{
            icon: 'accounts',
            title: 'Accounts',
            text: 'Agents run on an account. Choose one to see its sign-in and what new starts run on, or add another.',
        }"
        data-accounts
    >
        <template #item="{ item, row, selected }">
            <ListPageRow :item="row" :selected="selected" :data-account-row="item.id">
                <template #lead><DriverMark :driver="item.driver" /></template>
                <template #trail>
                    <template v-if="usageOf(item)">
                        <UsageMeter variant="row" :value="usageOf(item)?.value" :tip="usageOf(item)?.tip" />
                    </template>
                    <StateBadge :label="stateWordOf(item)" :tone="stateToneOf(item)" />
                </template>
            </ListPageRow>
        </template>
        <template v-if="accounts.addForm" #reader><AddAccountPart v-bind="accounts.addForm" /></template>
        <template v-else-if="reader" #reader><AccountReader :reader="reader" /></template>
    </ListPageLayout>
</template>
