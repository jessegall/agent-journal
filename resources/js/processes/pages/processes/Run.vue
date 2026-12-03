<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import PageHeader from "@library/PageHeader";
import ScrollPage from "@library/ScrollPage";
import { runs as runsRoute } from "@generated/routes/processes";
import type { RunPage } from "@library/CoreTypes";
import RunView from "./RunView.vue";

/**
 * One process run read in full, or that it is gone when the viewer cannot see it.
 */
const props = defineProps<{ runId: RunPage["runId"]; run: RunPage["run"] }>();

setLayoutProps({ title: `Run ${props.runId}` });
</script>

<template>
    <ScrollPage>
        <PageHeader :title="`Run ${runId}`" />
        <div class="px-4 pb-4">
            <template v-if="run"><RunView v-bind="run" /></template>
            <template v-else>
                <EmptyState title="This run was removed.">
                    <Button :href="runsRoute.url()" size="small">Runs</Button>
                </EmptyState>
            </template>
        </div>
    </ScrollPage>
</template>
