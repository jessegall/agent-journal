<script setup lang="ts">
import DriverMark from "@library/DriverMark";
import ListPageRow from "@library/ListPageRow";
import StateBadge from "@library/StateBadge";
import UsageMeter from "@library/UsageMeter";
import { useAppContext } from "@library/appContext";
import type { AccountListRowData } from "@library/CoreTypes";
import { accountTypeOf, measuredWindowsOf, stateToneOf, stateWordOf, windowLabelOf } from "./accountWords";

/**
 * One account in the list: its driver, its name, its kind and whether new starts run on it, how much of its usage is
 * spent, and its sign-in state.
 */
const props = defineProps<{ item: AccountListRowData; selected: boolean }>();
const { driverLabel } = useAppContext();

function detail(): string {
    const type = accountTypeOf(props.item.account.signIn.method, driverLabel(props.item.account.driver));

    return props.item.account.isStartDefault ? `${type} · default for new starts` : type;
}

function usage(): { value: number; tip: string } | null {
    const windows = measuredWindowsOf(props.item.account);
    if (windows.length === 0) return null;

    return {
        value: Math.max(...windows.map((window) => window.usedPercent ?? 0)),
        tip: windows.map((window) => `${windowLabelOf(window)} ${Math.round(window.usedPercent ?? 0)}% used`).join(" · "),
    };
}
</script>

<template>
    <ListPageRow :item="item" :selected="selected" :data-account-row="item.key">
        <template #lead><DriverMark :driver="item.account.driver" /></template>
        <template #subline>{{ detail() }}</template>
        <template #trail>
            <template v-if="usage()">
                <UsageMeter variant="row" :value="usage()?.value" :tip="usage()?.tip" />
            </template>
            <StateBadge :label="stateWordOf(item.account)" :tone="stateToneOf(item.account)" />
        </template>
    </ListPageRow>
</template>
