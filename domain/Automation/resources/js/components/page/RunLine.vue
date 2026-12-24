<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import TextLink from "@components/text/TextLink.vue";
import type { AutomationRunItemData } from "@generated/types/automation";
import { fullDayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import CheckOutput from "../history/CheckOutput.vue";

/**
 * One run on the page of an automation: its time, how it ended and why, and a way to what it did or to try it again.
 */

// ----------[ Setup ]----------

defineProps<{
    run: AutomationRunItemData;
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <li class="border-b border-line" data-history-run>
        <div class="flex min-h-10.5 items-center gap-3.5 text-body @max-2xl:gap-2.5">
            <time class="w-30.5 flex-none text-text-3 tabular-nums" :datetime="run.at">
                {{ fullDayTime(run.at, now) }}
            </time>
            <span
                class="inline-flex flex-none items-center gap-1.75"
                :class="run.hasFailed ? 'text-danger-text' : 'text-text-2'"
            >
                <template v-if="run.hasSucceeded">
                    <Icon name="tick" :size="14" />
                </template>
                <template v-else-if="run.hasFailed">
                    <Icon name="close" :size="14" />
                </template>
                {{ run.outcome }}
            </span>
            <template v-if="run.reason">
                <small class="min-w-0 py-1 text-small wrap-anywhere text-text-3">{{ run.reason }}</small>
            </template>
            <span class="flex-1" />
            <template v-if="run.tryAgain">
                <PageActionButton :action="run.tryAgain" size="touch" data-try-again />
            </template>
            <template v-else-if="run.href">
                <TextLink
                    :href="run.href"
                    class="inline-flex min-h-7 flex-none items-center px-2 text-field pointer-coarse:min-h-11"
                    data-run-link
                >
                    {{ translate("core.frontend.words.open") }}
                </TextLink>
            </template>
        </div>
        <template v-if="run.output">
            <CheckOutput :output="run.output" reason="" class="pb-2" />
        </template>
    </li>
</template>
