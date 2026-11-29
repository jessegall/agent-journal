<script setup lang="ts">
import { useAppContext } from '@library/appContext';
import type {
    AccountListData,
    AccountRowData,
} from '@generated/types/accounts';
import type { WindowResult } from '@library/PageTypes';
import { accountStart, remove, startDefaults } from '@generated/routes/accounts';
import { Link, useForm } from '@inertiajs/vue3';
import Button from '@library/Button';
import Dialog from '@library/Dialog';
import Field from '@library/Field';
import Select from '@library/Select';
import Toggle from '@library/Toggle';
import { formSendingHooks } from '@library/usePageChanges';
import { computed, nextTick, ref, useId, watch } from 'vue';
import AccountFactList from './AccountFactList.vue';
import AccountUsageDetails from './AccountUsageDetails.vue';
import { useAccountNaming } from '../../../accountNaming';
import { rowStateLook, signInAgainLabel } from '../../../accountLooks';

const { driverLabel, drivers } = useAppContext();

/**
 * Everything about one account in one dialog: its way back when it must sign in again, its name, whether new chats
 * start on it and with which model and effort, the facts the row leaves out, the usage its drivers reported and its recent starts. Removing it asks
 * inside the same dialog, with Back focused, so Enter never removes by accident.
 */
const props = defineProps<{
    account: AccountRowData;
    isOpen: boolean;
    now: Date;
}>();
const emit = defineEmits<{
    close: [];
    signInAgain: [];
    removalRefused: [reason: string];
}>();

const isAskingToRemove = ref(false);
const back = ref<InstanceType<typeof Button> | null>(null);
// The name field's id per mount, so the same account open in two windows keeps two fields.
const fieldId = `account-name-${useId()}`;
const { naming, refusal, canSave, saved, revert, save } = useAccountNaming(
    () => props.account,
);
const choosing = useForm({});

/** Why the journal refused a default, such as a model its driver no longer offers. */
const choiceRefusal = computed(
    () =>
        (choosing.errors as Record<string, string | undefined>).command ?? null,
);
const removing = useForm({});

const needsSignIn = computed(() => props.account.status === 'unauthenticated');
const isLeaving = computed(
    () =>
        props.account.status === 'removing' || props.account.status === 'removed',
);
const canBeDefault = computed(() => props.account.status === 'authenticated');
const look = computed(() =>
    drivers.value.find((driver) => driver.family === props.account.driver),
);
const modelOptions = computed(() =>
    (look.value?.models ?? []).map((model) => ({ value: model, label: model })),
);
const effortOptions = computed(() =>
    (look.value?.efforts ?? []).map((effort) => ({
        value: effort,
        label: effort,
    })),
);
const defaultLine = computed(() => {
    if (props.account.isStartDefault) {
        return 'New starts run on this account.';
    }

    return canBeDefault.value
        ? 'New starts run on another account.'
        : 'Sign in first.';
});

// Dates read as day, month, year and hours:minutes: 21 Nov 2026, 13:52.
const shortDate = new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

function dateOf(moment: string | null): string {
    return moment === null ? 'Not yet' : shortDate.format(new Date(moment));
}

const running = computed(() => {
    const count = props.account.runningCount;

    if (count === 0) {
        return 'None';
    }

    return count === 1 ? '1 agent' : `${count} agents`;
});

const recentStartsTerm = 'Recent starts';
const defaultTerm = 'Default for new starts';
const modelTerm = 'Model for new starts';
const effortTerm = 'Effort for new starts';
const useFacts = computed(() => {
    const facts = [
        { term: defaultTerm, value: '' },
        { term: modelTerm, value: '' },
        { term: effortTerm, value: '' },
        { term: 'Running now', value: running.value },
    ];

    if (props.account.recentStarts.length > 0) {
        facts.push({ term: recentStartsTerm, value: '' });
    }

    return facts;
});

const signInFacts = computed(() => [
    { term: 'State', value: rowStateLook(props.account).label },
    { term: 'Driver', value: driverLabel(props.account.driver) },
    { term: 'Method', value: props.account.signIn.title },
    { term: 'Billing', value: props.account.signIn.billingLabel },
    { term: 'Signed in as', value: props.account.identity ?? 'Not known' },
    { term: 'Workspace', value: props.account.workspace ?? 'Not known' },
    { term: 'Last checked', value: dateOf(props.account.checkedAt) },
    {
        term: 'Expires',
        value:
            props.account.expiresAt === null
                ? 'Never'
                : dateOf(props.account.expiresAt),
    },
]);

const isNameChanged = computed(() => naming.label !== props.account.label);

const consequence = computed(() => {
    const running = props.account.runningCount;

    if (running === 0) {
        return "This signs it out. Agents can't use it anymore, and its files are deleted.";
    }

    const agents = running === 1 ? '1 agent is' : `${running} agents are`;

    return `This signs it out and deletes its files. ${agents} still using it; it goes away when they finish.`;
});

watch(
    () => props.isOpen,
    (isOpen) => {
        if (isOpen) {
            // It opens on the saved name, with the focus on its close button, so nothing is selected or typed over.
            isAskingToRemove.value = false;
            revert();
        }
    },
);

/**
 * Escape in an edited name puts the saved name back and keeps the dialog open; a second Escape closes it.
 */
function escapeName(event: KeyboardEvent): void {
    if (!isNameChanged.value) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    revert();
}

/**
 * Sets what new chats start with on this account: whether it is the account they start on, and its model and effort;
 * turning it on moves the default here from another account.
 */
function setStartDefaults(change: {
    isDefault?: boolean;
    model?: string | null;
    effort?: string | null;
}): void {
    const { isStartDefault, startModel, startEffort } = props.account;

    choosing
        .transform(() => ({
            isDefault: change.isDefault ?? isStartDefault,
            model: change.model === undefined ? startModel : change.model,
            effort: change.effort === undefined ? startEffort : change.effort,
        }))
        .submit(startDefaults({ account: props.account.id }), {
            preserveScroll: true,
            ...formSendingHooks(),
        });
}

async function askToRemove(): Promise<void> {
    isAskingToRemove.value = true;
    await nextTick();
    (back.value?.$el as HTMLElement | undefined)?.focus();
}

/**
 * Removes the account once confirmed: its row reads Removing at once, until the page shows it gone or waiting for
 * its last session; a refusal is handed to the row, so it stays visible after the dialog closes.
 */
function confirmRemove(): void {
    const id = props.account.id;

    removing
        .optimistic<{ page: WindowResult<AccountListData> }>((shown) => {
            if (shown.page.status !== 'ready') {
                return {};
            }

            const rows = shown.page.data.rows.map((row) =>
                row.id === id ? { ...row, state: 'removing' as const } : row,
            );

            return {
                page: { ...shown.page, data: { ...shown.page.data, rows } },
            };
        })
        .submit(remove({ account: id }), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
            onError: (errors) =>
                emit(
                    'removalRefused',
                    Object.values(errors)[0] ?? 'The account was not removed.',
                ),
            ...formSendingHooks(),
        });
}

function signInAgain(): void {
    emit('close');
    emit('signInAgain');
}
</script>

<template>
    <Dialog
        :open="isOpen"
        :title="isAskingToRemove ? 'Remove this account?' : account.label"
        initial-focus="button[aria-label='Close']"
        @close="emit('close')"
    >
        <template v-if="isAskingToRemove">
            <div class="flex flex-col gap-3">
                <div class="rounded border border-line px-3 py-2">
                    <span class="block truncate text-card text-text">{{
                        account.label
                    }}</span>
                    <span class="text-small text-text-3">{{
                        driverLabel(account.driver)
                    }}</span>
                </div>
                <p class="text-text-2">{{ consequence }}</p>
            </div>
        </template>
        <template v-else>
            <template v-if="needsSignIn">
                <div
                    class="flex items-center justify-between gap-3 rounded border border-line px-3 py-2"
                >
                    <span class="text-text-2"
                        >This account must sign in again.</span
                    >
                    <Button
                        variant="bordered"
                        size="small"
                        @click="signInAgain"
                        >{{ signInAgainLabel(account) }}</Button
                    >
                </div>
            </template>
            <form @submit.prevent="canSave && save(() => undefined)">
                <Field
                    :id="fieldId"
                    v-model="naming.label"
                    label="Name"
                    :maxlength="80"
                    :error="refusal"
                    :hint="
                        naming.label.trim() === ''
                            ? 'A name is needed.'
                            : undefined
                    "
                    @keydown.esc="escapeName"
                >
                    <template #end>
                        <template v-if="canSave">
                            <Button
                                type="submit"
                                size="small"
                                :pending="naming.processing"
                                >Save</Button
                            >
                        </template>
                        <template v-else-if="saved">
                            <span
                                class="px-2 text-small text-tone-good"
                                aria-live="polite"
                                >✓ Saved</span
                            >
                        </template>
                    </template>
                </Field>
            </form>
            <section class="flex flex-col gap-2" aria-labelledby="account-use">
                <h4
                    id="account-use"
                    class="m-0 text-small font-semibold text-text-3"
                >
                    Use
                </h4>
                <AccountFactList :facts="useFacts">
                    <template #[defaultTerm]>
                        <span class="flex flex-wrap items-center gap-2">
                            <Toggle
                                :model-value="account.isStartDefault"
                                label="Default for new chats"
                                :disabled="!canBeDefault || account.isStartDefault || choosing.processing"
                                data-start-default
                                @update:model-value="setStartDefaults({ isDefault: true })"
                            />
                            <span class="text-small text-text-2" data-start-default-line>{{
                                defaultLine
                            }}</span>
                            <template v-if="choiceRefusal !== null">
                                <span
                                    class="basis-full text-small text-danger"
                                    role="alert"
                                    >{{ choiceRefusal }}</span
                                >
                            </template>
                        </span>
                    </template>
                    <template #[modelTerm]>
                        <Select
                            :model-value="account.startModel"
                            :options="modelOptions"
                            placeholder="The driver's own"
                            aria-label="Model for new starts"
                            data-start-model
                            @update:model-value="(model: string | null) => setStartDefaults({ model })"
                        />
                    </template>
                    <template #[effortTerm]>
                        <Select
                            :model-value="account.startEffort"
                            :options="effortOptions"
                            placeholder="The driver's own"
                            aria-label="Effort for new starts"
                            data-start-effort
                            @update:model-value="(effort: string | null) => setStartDefaults({ effort })"
                        />
                    </template>
                    <template #[recentStartsTerm]>
                        <ul class="m-0 flex list-none flex-col gap-1 p-0">
                            <template
                                v-for="start in account.recentStarts"
                                :key="start.sessionId"
                            >
                                <li>
                                    <Link
                                        :href="
                                            accountStart({
                                                session: start.sessionId,
                                            }).url
                                        "
                                        class="text-brand-text underline"
                                        >{{
                                            start.isRunning
                                                ? 'Running since'
                                                : 'Started'
                                        }}
                                        {{ dateOf(start.startedAt) }}</Link
                                    >
                                </li>
                            </template>
                        </ul>
                    </template>
                </AccountFactList>
            </section>
            <section
                class="flex flex-col gap-2"
                aria-labelledby="account-sign-in"
            >
                <h4
                    id="account-sign-in"
                    class="m-0 text-small font-semibold text-text-3"
                >
                    Sign-in
                </h4>
                <AccountFactList :facts="signInFacts" />
            </section>
            <template v-if="account.usage !== undefined">
                <AccountUsageDetails :usage="account.usage" :now="now" />
            </template>
        </template>
        <template #footer>
            <template v-if="isAskingToRemove">
                <span class="flex-1" />
                <Button ref="back" @click="isAskingToRemove = false"
                    >Back</Button
                >
                <Button
                    variant="danger"
                    :pending="removing.processing"
                    @click="confirmRemove"
                    >Remove account</Button
                >
            </template>
            <template v-else>
                <template v-if="!isLeaving">
                    <Button size="small" @click="askToRemove"
                        >Remove account</Button
                    >
                </template>
                <span class="flex-1" />
                <Button @click="emit('close')">Close</Button>
            </template>
        </template>
    </Dialog>
</template>
