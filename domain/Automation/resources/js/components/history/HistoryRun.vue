<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import TextLink from "@components/text/TextLink.vue";
import type { AutomationRunItemData } from "@generated/types/automation";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import CheckOutput from "./CheckOutput.vue";

/**
 * One run in the history of an automation: when and why it went off, and what it did with a link to it, or why not. One
 * that failed can be tried again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: AutomationRunItemData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const outcome = computed(() => (props.run.reason ? `${props.run.outcome}: ${props.run.reason}` : props.run.outcome));

const details = computed(() => {
    const { cause, startedAt, until, at } = props.run;

    if (until !== null) {
        if (until === at) return cause;

        const rangeEnd = translate("automation.frontend.history.until", { time: dayTime(until, now.value) });

        return `${cause} · ${rangeEnd}`;
    }

    if (startedAt === null) return cause;

    const ran = translate("automation.frontend.history.started_at", { time: dayTime(startedAt, now.value) });

    return `${cause} · ${ran}`;
});
</script>

<template>
    <li class="grid grid-cols-[auto_1fr_auto] items-start gap-x-3" data-history-run>
        <time class="text-text-3 tabular-nums" :datetime="run.at">{{ dayTime(run.at, now) }}</time>
        <div class="min-w-0">
            <p class="m-0 wrap-anywhere" :class="run.hasFailed ? 'text-tone-warn' : 'text-text-2'">{{ outcome }}</p>
            <template v-if="details">
                <p class="m-0 text-meta text-text-3" data-run-details>{{ details }}</p>
            </template>
            <template v-if="run.output">
                <CheckOutput :output="run.output" reason="" />
            </template>
        </div>
        <template v-if="run.tryAgain">
            <PageActionButton :action="run.tryAgain" data-try-again />
        </template>
        <template v-else-if="run.href">
            <TextLink :href="run.href" data-run-link>{{ translate("core.frontend.words.open") }}</TextLink>
        </template>
    </li>
</template>
