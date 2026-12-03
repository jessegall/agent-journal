<script setup lang="ts">
import { Deferred, router, setLayoutProps, useForm } from "@inertiajs/vue3";
import SkeletonLines from "@library/SkeletonLines";
import Button from "@library/Button";
import Card from "@library/Card";
import AccountConnectChoices from "@library/AccountConnectChoices";
import PageHeader from "@library/PageHeader";
import { githubDisconnect, githubHandovers, githubToken } from "@generated/routes/integrations";
import type { IntegrationsPage } from "@generated/types/integrations";
import RepositoryList from "./partials/RepositoryList.vue";

/**
 * The owner's connected accounts: GitHub, connected with a pasted token, or the way to connect it. The token field is
 * emptied whatever GitHub answers, so the token stays nowhere in the page.
 */
defineProps<IntegrationsPage>();

setLayoutProps({ title: "Integrations" });

const disconnectForm = useForm({});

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
                            Connect GitHub so the journal can list your repositories and clone them into projects. A
                            fine-grained token needs read access to Contents and Metadata.
                        </p>
                        <AccountConnectChoices service="GitHub" :token-address="githubToken().url"
                            :handover-address="githubHandovers().url" :reload-only="['github']" />
                    </template>
                </div>
            </Card>
        </div>
    </div>
</template>
