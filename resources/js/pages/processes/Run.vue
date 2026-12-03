<script setup lang="ts">
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import ScrollPage from "@components/reader/ScrollPage.vue";
import { runs as runsRoute } from "@generated/routes/processes";
import type { RunPage } from "@shared/CoreTypes";
import RunView from "./partials/RunView.vue";

/**
 * One process run read in full, or that it is gone when the viewer cannot see it.
 */
const props = defineProps<{ runId: RunPage["runId"]; run: RunPage["run"] }>();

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
