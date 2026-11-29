<script setup lang="ts">
import type { ProjectImportRowData } from '@generated/types/connections';
import { retry, store } from '@generated/routes/connections/imports';
import Button from '@kit/Button';
import Field from '@kit/Field';
import { keyedPost } from '@kit/keyedPost';
import { computed, nextTick, ref } from 'vue';

/**
 * New project from Git: a public https address and Clone, refused before anything starts when it is empty, not https
 * or carries a sign-in; then a row per import, newest first, waiting, cloning, ready, or failed with its reason and
 * Try again. An uncertain answer keeps the request id, so sending again finds the same import; a changed address
 * starts a new one. The same address twice shows its one row and moves focus to it.
 */
const props = defineProps<{ imports: ProjectImportRowData[] }>();

const address = ref('');
const problem = ref<string | null>(null);
const status = ref('');
const isSending = ref(false);
let requestId = crypto.randomUUID();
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

    if (url.protocol !== 'https:') return 'Only a public https address can be cloned.';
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

    if (sentAddress !== trimmed) {
        requestId = crypto.randomUUID();
    }

    sentAddress = trimmed;
    isSending.value = true;
    status.value = 'Sending the address…';
    keyedPost(store().url, { requestId, repository: trimmed }, requestId, {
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
    const key = crypto.randomUUID();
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
            <li
                v-for="row in rows"
                :key="row.id"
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
        </ul>
    </div>
</template>
