<script setup lang="ts">
import { Deferred, router, useForm } from "@inertiajs/vue3";
import { useAppContext } from "@shared/appContext";
import AccountConnectChoices from "@components/form/AccountConnectChoices.vue";
import Button from "@components/button/Button.vue";
import { githubDisconnect, githubHandovers, githubToken } from "@generated/routes/integrations";
import type { IntegrationsPage } from "@generated/types/integrations";
import RepositoryList from "./RepositoryList.vue";

/**
 * GitHub beside the list: the connected login with Disconnect and a page of its repositories, or the two ways to
 * connect it.
 */
defineProps<Pick<IntegrationsPage, "github" | "repositories">>();

const { installation } = useAppContext();
const disconnectForm = useForm({});

/** Starts the repositories over from GitHub's first page, narrowed to the words. */
function searchRepositories(words: string): void {
    router.reload({ only: ["repositories"], data: { page: undefined, q: words || undefined }, reset: ["repositories"] });
}

function disconnect(): void {
    disconnectForm.submit(githubDisconnect(), { preserveScroll: true });
}
</script>

<template>
    <article class="flex min-h-0 flex-1 flex-col gap-3 p-4" data-github-integration>
        <h2 class="text-title font-semibold">GitHub</h2>
        <template v-if="github">
            <p class="text-text-2" data-github-connected>
                Connected as <strong>{{ github.login }}</strong> · {{ github.source }}
            </p>
            <p class="text-small text-text-3">
                Disconnecting erases the journal's copy of the token. The token itself stays valid at GitHub until you
                revoke it there.
            </p>
            <div>
                <Button variant="bordered" size="small" :pending="disconnectForm.processing" data-github-disconnect
                    @click="disconnect">Disconnect</Button>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto">
                <Deferred data="repositories">
                    <template #fallback><RepositoryList /></template>
                    <template v-if="repositories">
                        <RepositoryList :page="repositories" @search="searchRepositories" />
                    </template>
                </Deferred>
            </div>
        </template>
        <template v-else>
            <p class="text-text-2">
                Connect GitHub so the journal can list your repositories and clone them into projects. A fine-grained
                token needs read access to Contents and Metadata.
            </p>
            <AccountConnectChoices service="GitHub"
                token-help-address="https://github.com/settings/personal-access-tokens/new" :token-address="githubToken().url"
                :handover-address="installation.isHosted ? githubHandovers().url : undefined" />
        </template>
    </article>
</template>
