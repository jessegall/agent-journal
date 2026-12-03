<script setup lang="ts">
import Reader from "@components/reader/Reader.vue";
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Toggle from "@components/form/Toggle.vue";
import UsageMeter from "./UsageMeter.vue";
import { useAppContext } from "@shared/appContext";
import { keyedPost } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { accounts, remove, startDefaults } from "@generated/routes/accounts";
import type { AccountReader } from "@shared/CoreTypes";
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
        return "New agents use this account because it was the first one signed in.";
    }

    return `New agents use ${reader.startAccountLabel} because it was the first account signed in.`;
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
        props.reader.rename.url,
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
    { value: "", label: "Provider default" },
    ...choices.value.models.map((model) => ({ value: model, label: model })),
]);
const effortOptions = computed(() => [
    { value: "", label: "Provider default" },
    ...choices.value.efforts.map((effort) => ({ value: effort, label: effort })),
]);
</script>

<template>
    <Reader compact :title="account.label" :abstract="summary" data-account-reader>
        <SettingGroup label="Account">
            <SettingRow :title="reader.rename.title" hint="Shown in the account list and the agent bar.">
                <Input v-model="name" :aria-label="reader.rename.title" data-account-name @blur="saveName" @keydown.enter="saveName" />
            </SettingRow>
            <template v-if="account.status === 'authenticated'">
                <SettingRow
                    title="Default account for new agents"
                    :hint="startDefaultHint"
                >
                    <Toggle
                        :model-value="account.isStartDefault"
                        label="Default account for new agents"
                        @update:model-value="(isDefault: boolean) => saveStartDefaults({ isDefault })"
                    />
                </SettingRow>
                <SettingRow
                    title="Default model"
                    hint="Used when starting an agent with this account. Leave blank to use the provider's default model."
                >
                    <Select
                        :model-value="account.startModel ?? ''"
                        :options="modelOptions"
                        @update:model-value="(model: string | null) => saveStartDefaults({ model })"
                    />
                </SettingRow>
                <SettingRow
                    title="Default effort"
                    hint="Used when starting an agent with this account. Leave blank to use the provider's default effort."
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
    </Reader>
</template>
