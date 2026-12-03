<script setup lang="ts">
import Button from "@components/button/Button.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import ReadReceipt from "@components/record/ReadReceipt.vue";
import { dateTime } from "@shared/format";
import { run as runRoute } from "@generated/routes/processes";
import type { RunOutcomePage } from "@shared/CoreTypes";
import HintText from "@components/Text/HintText.vue";

/**
 * A run's outcome as its notification shows it: its label, attempt and time, Open full run for a reader who may read
 * the run, and the receipt that marks the notification read.
 */
defineProps<{ runId: RunOutcomePage["runId"]; summary: RunOutcomePage["summary"] }>();

</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Run outcome">
            <template v-if="summary?.canOpenFullRun" #actions>
                <Button :href="runRoute.url(runId)" size="small">Open full run</Button>
            </template>
        </PageHeader>
        <div class="space-y-3 px-4 pb-4" data-run-outcome>
            <template v-if="summary">
                <HintText>
                    Recorded <time :datetime="summary.completedAt">{{ dateTime(summary.completedAt) }}</time>
                </HintText>
                <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2">
                    <dt class="text-text-3">Outcome</dt>
                    <dd>{{ summary.label }}</dd>
                    <dt class="text-text-3">Attempt</dt>
                    <dd>{{ summary.attemptReference }}</dd>
                </dl>
                <ReadReceipt target-key="run" :target-id="runId" />
            </template>
            <template v-else>
                <p class="text-text-2">This item is unavailable</p>
            </template>
        </div>
    </div>
</template>
