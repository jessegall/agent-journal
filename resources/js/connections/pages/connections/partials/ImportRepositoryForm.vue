<script setup lang="ts">
import { newRequestId } from '@library/requestId';
import type { ProjectImportRowData } from '@library/CoreTypes';
import type { IntegrationAccountData, IntegrationRepositoryData } from '@library/CoreTypes';
import { privateMethod as importPrivate, retry, store } from '@generated/routes/connections/imports';
import { integrations } from '@generated/routes/connections';
import Button from '@library/Button';
import Field from '@library/Field';
import { keyedPost } from '@library/keyedPost';
import { computed, nextTick, ref, watch } from 'vue';
import RepositoryPicker from './RepositoryPicker.vue';

/**
 * New project from Git: a public https address and Clone, or a repository one of the owner's connected accounts can
 * read, found as you type; then a row per import, newest first, with its state and Try again. A sole account is chosen
 * at once with Anonymous beside it, two need a choice. A repeat finds the same import by its request id, and the same
 * address and way in twice moves focus to its one row.
 */
const props = defineProps<{
    imports: ProjectImportRowData[];
    accounts: IntegrationAccountData[];
    repositories: IntegrationRepositoryData[];
}>();

const ANONYMOUS = '';
const accountId = ref(props.accounts.length === 1 ? props.accounts[0].id : ANONYMOUS);
watch(accountId, () => (requestId = newRequestId()));

const address = ref('');
const problem = ref<string | null>(null);
const status = ref('');
const isSending = ref(false);
let requestId = newRequestId();
let sentAddress: string | null = null;

const rows = computed(() => props.imports);

/** Why the address cannot be cloned, before anything is sent; none for a public https address. */
function problemOf(value: string): string | null {
    const trimmed = value.trim();

    if (trimmed === '') return 'Give the address of a Git repository.';

    let url: URL;
    try {
        url = new URL(trimmed);
    } catch {
        return 'Give a full https address, such as https://github.com/owner/project.git.';
    }

    if (url.protocol !== 'https:') return 'Only an https address can be cloned.';
    if (url.username || url.password || url.search) return 'Remove the sign-in or token from the address.';

    return null;
}

function statusOf(row: ProjectImportRowData): string {
    switch (row.status) {
        case 'pending':
            return 'Waiting for the journal host…';
        case 'cloning':
            return 'Cloning on the journal server…';
        case 'ready':
            return 'Ready · default environment · in New chat’s projects';
        default:
            return row.failure ?? 'The clone failed.';
    }
}

function clone(): void {
    const trimmed = address.value.trim();
    problem.value = problemOf(trimmed);

    if (problem.value !== null || isSending.value) {
        return;
    }

    const sent = `${accountId.value}\n${trimmed}`;

    if (sentAddress !== sent) {
        requestId = newRequestId();
    }

    sentAddress = sent;
    isSending.value = true;
    status.value = 'Sending the address…';
    const through = accountId.value === ANONYMOUS
        ? { url: store().url, payload: { requestId, repository: trimmed } }
        : { url: importPrivate().url, payload: { requestId, repository: trimmed, integrationAccountId: accountId.value } };

    keyedPost(through.url, through.payload, requestId, {
        onAccepted: async (flash) => {
            status.value = 'The journal took the address.';
            await nextTick();
            document.querySelector<HTMLElement>(`[data-import-row="${String(flash.projectImportId)}"]`)?.focus();
        },
        onRefused: (reason) => {
            problem.value = reason ?? 'The address was refused.';
            status.value = '';
        },
        onUncertain: () => (status.value = 'The journal did not answer: Clone again finds it if it took the address.'),
        onFinish: () => (isSending.value = false),
    });
}

function tryAgain(row: ProjectImportRowData): void {
    const key = newRequestId();
    keyedPost(retry(row.id).url, {}, key, {
        onAccepted: () => (status.value = `Trying ${row.label} again.`),
        onRefused: (reason) => (status.value = reason ?? 'It could not be tried again.'),
        onUncertain: () => (status.value = 'The journal did not answer.'),
        onFinish: () => undefined,
    });
}
</script>

<template>
    <div class="flex flex-col gap-2" data-import-repository>
        <template v-if="accounts.length > 0">
            <label class="flex flex-col gap-1 text-small text-text-2">
                Clone through
                <select v-model="accountId" class="rounded-md border border-line bg-surface px-2 py-1 text-body text-text" data-import-account>
                    <option :value="ANONYMOUS">No account: a public repository</option>
                    <template v-for="account in accounts" :key="account.id">
                        <option :value="account.id">
                            {{ account.label }} · {{ account.instance }}
                        </option>
                    </template>
                </select>
            </label>
        </template>
        <template v-else>
            <p class="m-0 text-small text-text-3">
                A private repository needs a connected account: <a :href="integrations().url">connect one in Integrations</a>.
            </p>
        </template>
        <template v-if="accountId !== ANONYMOUS">
            <RepositoryPicker
               
                :account-id="accountId"
                :repositories="repositories"
                @choose="(chosen) => (address = chosen)"
            />
        </template>
        <form class="flex items-end gap-2" @submit.prevent="clone">
            <Field
                v-model="address"
                label="Repository address"
                placeholder="https://github.com/owner/project.git"
                :error="problem ?? undefined"
                data-import-address
            />
            <Button type="submit" variant="primary" :pending="isSending" data-import-clone>Clone</Button>
        </form>
        <p class="sr-only" role="status" data-import-status>{{ status }}</p>
        <ul class="m-0 flex list-none flex-col gap-1 p-0" data-import-rows>
            <template v-for="row in rows" :key="row.id">
                <li
                   
                   
                    tabindex="-1"
                    class="flex items-center gap-2 rounded px-2 py-1"
                    :data-import-row="row.id"
                >
                    <span class="font-medium">{{ row.label }}</span>
                    <span class="text-small text-muted-foreground" :class="{ 'text-danger': row.status === 'failed' }">{{
                        statusOf(row)
                    }}</span>
                    <span class="flex-1"></span>
                    <template v-if="row.status === 'failed'">
                        <Button size="small" data-import-retry @click="tryAgain(row)">Try again</Button>
                    </template>
                </li>
            </template>
        </ul>
    </div>
</template>
