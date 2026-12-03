<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@library/Button";
import ConfirmAction from "@library/ConfirmAction";
import Input from "@library/Input";
import Select from "@library/Select";
import SettingGroup from "@library/SettingGroup";
import SettingRow from "@library/SettingRow";
import StateBadge from "@library/StateBadge";
import Toggle from "@library/Toggle";
import UsageMeter from "@library/UsageMeter";
import { useAppContext } from "@library/appContext";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { accounts, remove, rename, startDefaults } from "@generated/routes/accounts";
import type { AccountReader } from "@library/CoreTypes";
import { accountTypeOf, dayOf, hasExpired, resetTimeOf, stateToneOf, stateWordOf, windowLabelOf } from "./accountWords";

/**
 * One account read in full: its name, for a signed-in account whether new starts run on it and their model and
 * effort, its sign-in, its usage windows, and its removal. Each change is sent on its own as it is made.
 */
const props = defineProps<{ reader: AccountReader }>();
const { driverLook, driverLabel } = useAppContext();

const account = computed(() => props.reader.account);
// A driver no family declares now offers no models or efforts of its own; the driver's own is then the only choice.
const choices = computed(() => {
    const shown = driverLook(account.value.driver);

    return shown.type === "declared" ? shown.look : { models: [], efforts: [] };
});
const name = ref(account.value.label);
const refusal = ref<string | null>(null);

watch(account, (current) => (name.value = current.label));

const summary = computed(() => {
    const type = accountTypeOf(account.value.signIn.method, driverLabel(account.value.driver));

    return account.value.expiresAt === null ? type : `${type} · Expires ${dayOf(account.value.expiresAt)}`;
});

// Where new starts of this driver run, as the server worked it out: this account, the default one or the first signed in.
const startDefaultHint = computed(() => {
    const reader = props.reader;
    if (account.value.isStartDefault) return "New starts run on this account.";
    if (reader.hasStartDefault) return `New starts run on ${reader.startAccountLabel}, the default.`;
    if (reader.startAccountId === null) return "No account is the default, and none is signed in.";
    if (reader.startAccountId === account.value.id) {
        return "No account is the default, so new starts run on this account, the first one signed in.";
    }

    return `No account is the default, so new starts run on ${reader.startAccountLabel}, the first one signed in.`;
});

const signInHelp = computed(() => {
    const current = account.value;
    if (current.status === "authenticated") {
        const running = current.runningCount === 1 ? "1 agent runs" : `${current.runningCount} agents run`;
        const expiry = current.expiresAt === null ? "" : ` It expires on ${dayOf(current.expiresAt)}.`;

        return `With a ${current.signIn.title.toLowerCase()}; ${running} on it now.${expiry}`;
    }

    return hasExpired(current)
        ? "Expired. Sign in again so agents can use it."
        : "Not signed in yet. Sign in so agents can use it.";
});

function send(url: string, body: Record<string, string | number>): void {
    refusal.value = null;
    keyedPost(url, body, newRequestId(), {
        onAccepted: () => undefined,
        onRefused: (reason) => (refusal.value = reason),
        onUncertain: () => (refusal.value = "The change may not have been saved; read the page again."),
    });
}

function saveName(): void {
    if (name.value.trim() === "" || name.value === account.value.label) return;
    router.patch(
        rename.url(account.value.id),
        { label: name.value, seenRevision: account.value.nameRevision },
        { preserveScroll: true, preserveState: true, headers: { "Idempotency-Key": newRequestId() } },
    );
}

function saveStartDefaults(change: { isDefault?: boolean; model?: string | null; effort?: string | null }): void {
    const isDefault = change.isDefault ?? account.value.isStartDefault;
    send(startDefaults.url(account.value.id), {
        isDefault: isDefault ? "1" : "0",
        model: (change.model === undefined ? account.value.startModel : change.model) ?? "",
        effort: (change.effort === undefined ? account.value.startEffort : change.effort) ?? "",
    });
}

function removeAccount(): void {
    router.delete(remove.url(account.value.id), {
        preserveScroll: true,
        headers: { "Idempotency-Key": newRequestId() },
        onError: (errors) => (refusal.value = Object.values(errors)[0] ?? null),
    });
}

const modelOptions = computed(() => [
    { value: "", label: "The driver's own" },
    ...choices.value.models.map((model) => ({ value: model, label: model })),
]);
const effortOptions = computed(() => [
    { value: "", label: "The driver's own" },
    ...choices.value.efforts.map((effort) => ({ value: effort, label: effort })),
]);
</script>

<template>
    <article class="space-y-4 p-4" data-account-reader>
        <header>
            <h2 class="text-title font-semibold">{{ account.label }}</h2>
            <p class="text-text-2">{{ summary }}</p>
        </header>
        <SettingGroup label="Account">
            <SettingRow title="Name" hint="Shown in the account list and the agent bar.">
                <Input v-model="name" aria-label="Name" data-account-name @blur="saveName" @keydown.enter="saveName" />
            </SettingRow>
            <template v-if="account.status === 'authenticated'">
                <SettingRow
                    title="Default for new starts"
                    :hint="startDefaultHint"
                >
                    <Toggle
                        :model-value="account.isStartDefault"
                        label="Default for new starts"
                        @update:model-value="(isDefault: boolean) => saveStartDefaults({ isDefault })"
                    />
                </SettingRow>
                <SettingRow
                    title="Model for new starts"
                    hint="The model new starts run on this account; the driver's own when none is chosen."
                >
                    <Select
                        :model-value="account.startModel ?? ''"
                        :options="modelOptions"
                        @update:model-value="(model: string | null) => saveStartDefaults({ model })"
                    />
                </SettingRow>
                <SettingRow
                    title="Effort for new starts"
                    hint="The effort new starts run on this account; the driver's own when none is chosen."
                >
                    <Select
                        :model-value="account.startEffort ?? ''"
                        :options="effortOptions"
                        @update:model-value="(effort: string | null) => saveStartDefaults({ effort })"
                    />
                </SettingRow>
            </template>
            <SettingRow title="Sign-in" :hint="signInHelp">
                <template v-if="account.status === 'unauthenticated'">
                    <Button size="small" :href="accounts({ query: { add: 1, again: account.id } })">Sign in again</Button>
                </template>
                <template v-else>
                    <StateBadge :label="stateWordOf(account)" :tone="stateToneOf(account)" />
                </template>
            </SettingRow>
        </SettingGroup>
        <template v-if="refusal">
            <p role="alert" class="text-small text-danger">{{ refusal }}</p>
        </template>
        <template v-if="account.usage">
            <SettingGroup label="Usage">
                <template v-for="window in account.usage.windows" :key="`${window.limitId}${window.slot}`">
                    <SettingRow
                        :title="windowLabelOf(window)"
                        :hint="window.resetsAt ? `Resets ${resetTimeOf(window.resetsAt)}.` : undefined"
                        block
                    >
                        <template v-if="window.usedPercent === null">Usage unavailable</template>
                        <template v-else>
                            <UsageMeter
                                variant="group"
                                :value="window.usedPercent"
                                :tip="`${windowLabelOf(window)} used`"
                            />
                        </template>
                    </SettingRow>
                </template>
            </SettingGroup>
        </template>
        <SettingGroup label="Removal">
            <SettingRow title="Remove account" hint="Its sign-in is deleted; agents can no longer start on it.">
                <span data-remove-account>
                    <ConfirmAction
                        label="Remove"
                        :question="`Remove ${account.label} and its sign-in?`"
                        confirm-label="Remove"
                        @confirm="removeAccount"
                    />
                </span>
            </SettingRow>
        </SettingGroup>
    </article>
</template>
