<script setup lang="ts">
import IconButton from "@library/IconButton";
import { router, setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import DriverMark from "@library/DriverMark";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListPager from "@library/ListPager";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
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
defineProps<{
    chosen: AccountsPage["chosen"];
    back: AccountsPage["back"];
    accounts: NonNullable<AccountsPage["accounts"]>;
    reader?: AccountsPage["reader"];
}>();
const { driverLabel } = useAppContext();

setLayoutProps({ title: "Accounts" });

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

/**
 * Opens the account at its own address beside the list, keeping the list's page and the way back.
 */
function open(row: AccountRowData): void {
    const kept = new URLSearchParams(window.location.search);
    kept.delete("add");
    kept.delete("usage_page");

    router.get(accountRoute.url(row.id, { query: Object.fromEntries(kept) }), {}, {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <template v-if="accounts.rows.length === 0 && !accounts.addForm">
        <div class="relative h-full">
            <EmptyState
                title="No accounts yet"
                text="Agents run on an account. Add one so they can start work."
                icon="account"
                fill
                data-accounts-empty
            >
                <Button size="small" @click="adding">Add account</Button>
            </EmptyState>
        </div>
    </template>
    <template v-else>
        <ListReaderLayout
            :narrow-shows="accounts.addForm || reader ? 'reader' : 'list'"
            :back="{ href: accountsRoute.url(), label: 'Accounts' }"
        >
            <template #top>
                <PageHeader title="Accounts" :count="accounts.total">
                    <template #actions>
                        <template v-if="back">
                            <IconButton icon="back" :href="back" label="Back to the accounts" />
                        </template>
                        <Button variant="primary" size="small" data-add-account @click="adding">Add account</Button>
                    </template>
                </PageHeader>
            </template>
            <template #list>
                <template v-if="accounts.rows.length === 0">
                    <EmptyState
                        title="No accounts yet"
                        text="Agents run on an account. Add one so they can start work."
                        icon="account"
                    >
                        <Button size="small" @click="adding">Add account</Button>
                    </EmptyState>
                </template>
                <template v-else>
                    <ul role="list" data-accounts>
                        <template v-for="row in accounts.rows" :key="row.id">
                            <li>
                                <ListRow
                                    variant="two"
                                    opens
                                    :selected="row.id === chosen"
                                    :data-account-row="row.id"
                                    @click="open(row)"
                                >
                                    <template #lead><DriverMark :driver="row.driver" /></template>
                                    <template #title>{{ row.label }}</template>
                                    <template #subline>{{ detailOf(row) }}</template>
                                    <template #trail>
                                        <template v-if="usageOf(row)">
                                            <UsageMeter
                                                variant="row"
                                                :value="usageOf(row)?.value"
                                                :tip="usageOf(row)?.tip"
                                            />
                                        </template>
                                        <StateBadge :label="stateWordOf(row)" :tone="stateToneOf(row)" />
                                    </template>
                                </ListRow>
                            </li>
                        </template>
                    </ul>
                    <ListPager :page="accounts.page" :last-page="accounts.lastPage" />
                </template>
            </template>
            <template #reader>
                <template v-if="accounts.addForm">
                    <AddAccountPart v-bind="accounts.addForm" />
                </template>
                <template v-else-if="reader">
                    <AccountReader :reader="reader" />
                </template>
                <template v-else>
                    <ReaderStart icon="accounts" title="Accounts" text="Agents run on an account. Choose one to see its sign-in and what new starts run on, or add another.">
                        <Button size="small" @click="adding">Add account</Button>
                    </ReaderStart>
                </template>
            </template>
        </ListReaderLayout>
    </template>
</template>
