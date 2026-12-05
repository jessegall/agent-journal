<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import LinkedListItem from "@components/list/LinkedListItem.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import { run as runRoute } from "@generated/routes/processes";
import type { RunListPage } from "@shared/CoreTypes";

/**
 * The caller's newest process runs, each with the operations it ran, its mode and when it started.
 */
defineProps<{ items: NonNullable<RunListPage["items"]> }>();

</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Runs" />
        <template v-if="items.length === 0">
            <EmptyState title="No run yet." />
        </template>
        <template v-else>
            <ul role="list" data-process-runs>
                <template v-for="run in items" :key="run.id">
                    <LinkedListItem :href="runRoute.url(run.id)" :status="run.lifecycle">
                        <template #title>Run {{ run.id }}</template>
                        <template #subline
                            >{{ run.operations.join(", ") }} ·
                            {{ run.mode === "evidence" ? "evidence only" : "normal" }} · started
                            {{ run.startedAt }}</template
                        >
                    </LinkedListItem>
                </template>
            </ul>
        </template>
    </div>
</template>
