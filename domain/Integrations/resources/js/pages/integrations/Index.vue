<script setup lang="ts">
import { Deferred, router, setLayoutProps, useForm } from "@inertiajs/vue3";
import SkeletonLines from "@library/SkeletonLines";
import Button from "@library/Button";
import Card from "@library/Card";
import Field from "@library/Field";
import PageHeader from "@library/PageHeader";
import TextLink from "@library/TextLink";
import { githubDisconnect, githubToken } from "@generated/routes/integrations";
import type { IntegrationsPage } from "@generated/types/integrations";
import RepositoryList from "./partials/RepositoryList.vue";

/**
 * The owner's connected accounts: GitHub, connected with a pasted token, or the way to connect it. The token field is
 * emptied whatever GitHub answers, so the token stays nowhere in the page.
 */
defineProps<IntegrationsPage>();

setLayoutProps({ title: "Integrations" });

const tokenForm = useForm({ token: "" });
const disconnectForm = useForm({});

function connect(): void {
    tokenForm.submit(githubToken(), { preserveScroll: true, onFinish: () => tokenForm.reset("token") });
}

/** Reads the repositories again: another page of GitHub's list, or the first page narrowed to the words. */
function readRepositories(page: number, words: string): void {
    router.reload({ only: ["repositories"], data: { page, q: words || undefined } });
}

function disconnect(): void {
    disconnectForm.submit(githubDisconnect(), { preserveScroll: true });
}
</script>

<template>
    <div class="flex h-full flex-col" data-integrations>
        <PageHeader title="Integrations" />
        <div class="max-w-2xl space-y-4 p-4">
            <Card data-github-integration>
                <div class="space-y-3">
                    <h2 class="text-title font-semibold">GitHub</h2>
                    <template v-if="github">
                        <p class="text-text-2" data-github-connected>
                            Connected as <strong>{{ github.login }}</strong> · {{ github.source }}
                        </p>
                        <p class="text-small text-text-3">
                            Disconnecting erases the journal's copy of the token. The token itself stays valid at GitHub
                            until you revoke it there.
                        </p>
                        <Button variant="bordered" size="small" :pending="disconnectForm.processing" data-github-disconnect
                            @click="disconnect">Disconnect</Button>
                        <Deferred data="repositories">
                            <template #fallback><SkeletonLines :count="4" /></template>
                            <template v-if="repositories">
                                <RepositoryList :page="repositories" @read="readRepositories" />
                            </template>
                        </Deferred>
                    </template>
                    <template v-else>
                        <p class="text-text-2">
                            Connect GitHub so the journal can list your repositories and clone them into projects. Paste a
                            token: a fine-grained one needs read access to Contents and Metadata, or run
                            <code>gh auth token</code> on a computer where the GitHub CLI is signed in and paste what it
                            prints.
                        </p>
                        <form class="space-y-3" data-github-token-form @submit.prevent="connect">
                            <Field v-model="tokenForm.token" label="GitHub token" secret autocomplete="off"
                                :error="tokenForm.errors.token" />
                            <div class="flex items-center gap-3">
                                <Button type="submit" variant="primary" size="small" :pending="tokenForm.processing">
                                    Connect GitHub
                                </Button>
                                <TextLink href="https://github.com/settings/tokens" target="_blank" rel="noreferrer">
                                    GitHub token settings
                                </TextLink>
                            </div>
                        </form>
                    </template>
                </div>
            </Card>
        </div>
    </div>
</template>
