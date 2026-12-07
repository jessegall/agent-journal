<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import { provideHostKey } from "@shared/hostKey";
import type { ShellRequestsPage } from "@shared/CoreTypes";
import BundleApprovals from "./partials/BundleApprovals.vue";
import RequestTable from "./partials/RequestTable.vue";
import ShellReviewTools from "./partials/ShellReviewTools.vue";

/**
 * The project owner's review of command classification: the requests by state, the project's own rules and the module
 * bundles waiting for approval. Classifying a command does not allow it to run.
 */
defineProps<{
    search: ShellRequestsPage["search"];
    status: ShellRequestsPage["status"];
    sort: ShellRequestsPage["sort"];
    requests: NonNullable<ShellRequestsPage["requests"]>;
    rules: NonNullable<ShellRequestsPage["ruleItems"]>;
    bundles: NonNullable<ShellRequestsPage["bundles"]>;
}>();
// The bundles waiting for approval are what their approval form changes: they reload after one sends.
provideHostKey("bundles");

</script>

<template>
    <main class="flex h-full min-h-0 flex-col gap-4 overflow-y-auto p-4" scroll-region>
        <h1 class="text-heading">Command review</h1>
        <p class="text-text-3">Classifying a command does not allow it to run.</p>
        <RequestTable :list="requests" :search="search" :status="status" :sort="sort" />
        <TitledSection title="Rules" compact aria-label="Rules" data-command-rules>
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
        </TitledSection>
        <ShellReviewTools />
        <BundleApprovals v-bind="bundles" />
    </main>
</template>
