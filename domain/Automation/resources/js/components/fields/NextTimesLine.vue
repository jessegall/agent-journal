<script setup lang="ts">
import type { TimeTriggerData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { computed } from "vue";
import { useNextTimes } from "../../composables/useNextTimes";
import { today } from "../../timeZones";
import NextTime from "../form/NextTime.vue";

/**
 * The next three times of a time under it, on the clock of its own time zone. It shows nothing while the time is not
 * whole.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    trigger: TimeTriggerData;
}>();

// ----------[ Composables ]----------

const { times } = useNextTimes(() => props.trigger);

// ----------[ Computed ]----------

/** Whether a repeat has yet to come to its first day: the first of the times is then the day it starts. */
const isStillToStart = computed(
    () => props.trigger.repeat.type !== "once" && props.trigger.localTime.slice(0, 10) > today(props.trigger.timezone),
);
</script>

<template>
    <template v-if="times">
        <div
            class="flex flex-wrap gap-x-3.5 border-t border-line px-3.5 pt-2.25 pb-2.5 text-small text-text-3 tabular-nums pointer-coarse:text-body"
            role="status"
            data-next-times
        >
            <span class="text-text-2">
                {{
                    translate(isStillToStart ? "automation.frontend.repeat.starts" : "automation.frontend.repeat.next")
                }}
            </span>
            <template v-if="times.length === 0">
                <span data-no-next-time>{{ translate("automation.frontend.repeat.no_next") }}</span>
            </template>
            <template v-else>
                <ol class="contents">
                    <template v-for="time in times" :key="time.at">
                        <NextTime :time="time" :timezone="trigger.timezone" />
                    </template>
                </ol>
            </template>
        </div>
    </template>
</template>
