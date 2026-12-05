<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import UsageMeterItem from "./UsageMeterItem.vue";
import { useAppContext } from "@shared/appContext";
import type { AccountListItemData } from "@shared/CoreTypes";
import { accountTypeOf, measuredWindowsOf, stateToneOf, stateWordOf, windowLabelOf } from "./accountWords";

/**
 * One account in the list: its driver, its name, its kind and whether new starts run on it, how much of its usage is
 * spent, and its sign-in state.
 */
const props = defineProps<{ item: AccountListItemData; selected: boolean }>();
const { driverLabel } = useAppContext();

function detail(): string {
    const type = accountTypeOf(props.item.account.signIn.method, driverLabel(props.item.account.driver));

    return props.item.account.isStartDefault ? `${type} · default for new agents` : type;
}

function usage(): { value: number; tip: string } | null {
    const windows = measuredWindowsOf(props.item.account);
    if (windows.length === 0) return null;

    return {
        value: Math.max(...windows.map((window) => window.usedPercent ?? 0)),
        tip: windows
            .map((window) => `${windowLabelOf(window)} ${Math.round(window.usedPercent ?? 0)}% used`)
            .join(" · "),
    };
}
</script>

<template>
    <ListPageItem :item="item" :selected="selected" :data-account-row="item.key">
        <template #lead><DriverMark :driver="item.account.driver" /></template>
        <template #subline>{{ detail() }}</template>
        <template #trail>
            <template v-if="usage()">
                <UsageMeterItem :value="usage()?.value" :tip="usage()?.tip" />
            </template>
            <StateBadge :label="stateWordOf(item.account)" :tone="stateToneOf(item.account)" />
        </template>
    </ListPageItem>
</template>
