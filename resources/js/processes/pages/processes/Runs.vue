<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@library/EmptyState";
import LinkedListRow from "@library/LinkedListRow";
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
                    <LinkedListRow :href="runRoute.url(run.id)" :status="run.lifecycle">
                        <template #title>Run {{ run.id }}</template>
                        <template #subline
                            >{{ run.operations.join(", ") }} ·
                            {{ run.mode === "evidence" ? "evidence only" : "normal" }} · started
                            {{ run.startedAt }}</template
                        >
                    </LinkedListRow>
                </template>
            </ul>
        </template>
    </div>
</template>
