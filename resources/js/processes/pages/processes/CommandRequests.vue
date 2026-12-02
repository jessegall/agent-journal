<script setup lang="ts">
import { provideHostProp } from "@library/hostProp";
import { setLayoutProps } from "@inertiajs/vue3";
import type { CommandRequestsPage } from "@library/CoreTypes";
import BundleApprovals from "./BundleApprovals.vue";
import RequestTable from "./partials/RequestTable.vue";

/**
 * The project owner's review of command classification: the requests by state, the project's own rules and the module
 * bundles waiting for approval. Classifying a command does not allow it to run.
 */
defineProps<{
    search: CommandRequestsPage["search"];
    status: CommandRequestsPage["status"];
    sort: CommandRequestsPage["sort"];
    requests: NonNullable<CommandRequestsPage["requests"]>;
    rules: NonNullable<CommandRequestsPage["rules"]>;
    bundles: NonNullable<CommandRequestsPage["bundles"]>;
}>();
// The bundles waiting for approval are what their approval form changes: they reload after one sends.
provideHostProp("bundles");

setLayoutProps({ title: "Command review" });
</script>

<template>
    <main class="flex h-full min-h-0 flex-col gap-4 overflow-y-auto p-4" scroll-region>
        <h1 class="text-heading">Command review</h1>
        <p class="text-text-3">Classifying a command does not allow it to run.</p>
        <RequestTable :list="requests" :search="search" :status="status" :sort="sort" />
        <section class="flex flex-col gap-2" aria-label="Rules" data-command-rules>
            <h2 class="text-heading">Rules</h2>
            <template v-if="rules.length === 0">
                <p class="text-text-3">The project has no rule of its own yet.</p>
            </template>
            <template v-else>
                <ul class="flex flex-col gap-2">
                    <template v-for="row in rules" :key="row.id">
                        <li>
                            <strong>{{ row.ruleId }} ({{ row.owner }}) revision {{ row.revision }}</strong>
                            <p>{{ row.state }} · {{ row.reason }}</p>
                        </li>
                    </template>
                </ul>
            </template>
        </section>
        <BundleApprovals v-bind="bundles" />
    </main>
</template>
