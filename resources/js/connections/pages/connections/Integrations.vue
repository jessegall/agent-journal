<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import ServiceMark from "@library/ServiceMark";
import StateBadge from "@library/StateBadge";
import { useAppContext } from "@library/appContext";
import { useListQuery } from "@library/useListQuery";
import type { AttemptPhase, IntegrationAccountData, IntegrationsPage } from "@library/CoreTypes";
import IntegrationAccount from "./partials/IntegrationAccount.vue";
import IntegrationCliConnect from "./partials/IntegrationCliConnect.vue";
import IntegrationConnect from "./partials/IntegrationConnect.vue";

/**
 * The services the journal can connect to, and the one chosen read beside them: what it lets the journal do, the
 * owner's accounts there, the connections under way, and Connect while none is connected.
 */
const props = defineProps<{
    service: IntegrationsPage["service"];
    tunnelSettingsUrl: IntegrationsPage["tunnelSettingsUrl"];
    catalogue: NonNullable<IntegrationsPage["catalogue"]>;
}>();
const { visit } = useListQuery();
const { installation } = useAppContext();

setLayoutProps({ title: "Integrations" });

const ATTEMPT_WORDS: Partial<Record<AttemptPhase, string>> = {
    reserved: "Opening the service…",
    "awaiting-registration": "Waiting for an administrator to register the journal at the service.",
    "awaiting-consent": "Waiting for the service…",
    exchanging: "Connecting…",
    "awaiting-confirmation": "Confirm the account to finish connecting.",
};

const chosenKey = computed(() => props.service || (props.catalogue.services[0]?.key ?? null));
const chosen = computed(() => props.catalogue.services.find((service) => service.key === chosenKey.value) ?? null);

function accountsOf(provider: string): IntegrationAccountData[] {
    return props.catalogue.accounts.rows.filter((account) => account.provider === provider);
}

function connectedOf(provider: string): IntegrationAccountData | null {
    return accountsOf(provider).find((account) => account.status === "active") ?? null;
}

const connectedCount = computed(
    () => props.catalogue.accounts.rows.filter((account) => account.status === "active").length,
);
const reconnectId = computed(() =>
    chosen.value === null
        ? ""
        : (accountsOf(chosen.value.key).find((account) => account.actions.includes("reconnect"))?.id ?? ""),
);
</script>

<template>
    <template v-if="catalogue.services.length === 0">
        <div class="relative h-full">
            <EmptyState
                title="No integrations installed"
                text="An integration module adds a service the journal can connect to."
                icon="connections"
                fill
            />
        </div>
    </template>
    <template v-else>
        <ListReaderLayout :narrow-shows="chosen ? 'reader' : 'list'" :back="{ href: '?', label: 'Integrations' }">
            <template #top>
                <PageHeader title="Integrations" :count="connectedCount" />
            </template>
            <template #list>
                <ul role="list" data-integrations>
                    <template v-for="service in catalogue.services" :key="service.key">
                        <li>
                            <ListRow
                                variant="two"
                                opens
                                :selected="service.key === chosenKey"
                                @click="visit({ service: service.key })"
                            >
                                <template #lead
                                    ><ServiceMark :provider="service.key" :label="service.label"
                                /></template>
                                <template #title>{{ service.label }}</template>
                                <template #subline>{{
                                    connectedOf(service.key)
                                        ? `Connected as ${connectedOf(service.key)?.label}`
                                        : (service.abilities[0] ?? service.defaultBase)
                                }}</template>
                                <template #trail>
                                    <template v-if="connectedOf(service.key)"
                                        ><StateBadge label="Connected" tone="good"
                                    /></template>
                                </template>
                            </ListRow>
                        </li>
                    </template>
                </ul>
            </template>
            <template #reader>
                <template v-if="chosen">
                    <article class="space-y-4 p-4" data-integration-reader>
                        <header class="flex items-center gap-3">
                            <ServiceMark :provider="chosen.key" :label="chosen.label" :size="36" />
                            <div>
                                <h2 class="text-title font-semibold">{{ chosen.label }}</h2>
                                <p class="text-text-2">
                                    {{
                                        connectedOf(chosen.key)
                                            ? `Connected as ${connectedOf(chosen.key)?.label} on ${connectedOf(chosen.key)?.instance}`
                                            : "Not connected"
                                    }}
                                </p>
                            </div>
                        </header>
                        <section>
                            <p class="text-text-3">It lets the journal</p>
                            <ul class="list-disc pl-5">
                                <template v-for="ability in chosen.abilities" :key="ability"
                                    ><li>{{ ability }}</li></template
                                >
                            </ul>
                        </section>
                        <template v-for="account in accountsOf(chosen.key)" :key="account.id">
                            <IntegrationAccount :account="account" />
                        </template>
                        <template
                            v-for="attempt in catalogue.attempts.filter((each) => each.provider === chosen?.key)"
                            :key="attempt.id"
                        >
                            <p class="text-text-3" data-integration-attempt>
                                {{ ATTEMPT_WORDS[attempt.phase] ?? attempt.reason }}
                            </p>
                        </template>
                        <template v-if="connectedOf(chosen.key) === null">
                            <template v-if="chosen.key === 'github' && installation.canRunOnMachine">
                                <IntegrationCliConnect />
                            </template>
                            <template v-if="chosen.isCallbackReady">
                                <IntegrationConnect
                                    :service="chosen"
                                    :saved-base="accountsOf(chosen.key)[0]?.instance ?? ''"
                                    :reconnect-account-id="reconnectId"
                                />
                            </template>
                            <template v-else>
                                <div class="space-y-2 rounded-lg border border-line p-4" data-no-tunnel>
                                    <p class="font-medium">No tunnel is set up</p>
                                    <p class="text-text-2">
                                        After you authorize {{ chosen.label }}, it sends you back to this journal at a
                                        public https address, and this journal has none yet. Set up a tunnel, and
                                        Connect comes back here.
                                    </p>
                                    <Button :href="tunnelSettingsUrl" variant="bordered" size="small"
                                        >Set up the tunnel</Button
                                    >
                                </div>
                            </template>
                        </template>
                    </article>
                </template>
            </template>
        </ListReaderLayout>
    </template>
</template>
