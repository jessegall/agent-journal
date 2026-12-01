<script setup lang="ts">
import { Link, setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@library/EmptyState";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import { run as runRoute } from "@generated/routes/processes";
import type { RunListPage } from "@library/CoreTypes";

/**
 * The caller's newest process runs, each with the operations it ran, its mode and when it started.
 */
defineProps<{ runs: NonNullable<RunListPage["runs"]> }>();

setLayoutProps({ title: "Runs" });
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Runs" />
        <template v-if="runs.length === 0">
            <EmptyState title="No run yet." />
        </template>
        <template v-else>
            <ul role="list" data-process-runs>
                <template v-for="run in runs" :key="run.id">
                    <li>
                        <Link :href="runRoute.url(run.id)" class="block">
                            <ListRow variant="two" opens>
                                <template #title>Run {{ run.id }}</template>
                                <template #subline
                                    >{{ run.operations.join(", ") }} ·
                                    {{ run.mode === "evidence" ? "evidence only" : "normal" }} · started
                                    {{ run.startedAt }}</template
                                >
                                <template #trail
                                    ><span class="text-text-3">{{ run.lifecycle }}</span></template
                                >
                            </ListRow>
                        </Link>
                    </li>
                </template>
            </ul>
        </template>
    </div>
</template>
