<script setup lang="ts">
import type { TimeTriggerData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { useNextTimes } from "../../composables/useNextTimes";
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
</script>

<template>
    <div
        v-if="times"
        class="flex flex-wrap gap-x-3.5 border-t border-line px-3.5 pt-2.25 pb-2.5 text-small text-text-3 tabular-nums pointer-coarse:text-body"
        role="status"
        data-next-times
    >
        <span class="text-text-2">{{ translate("automation.frontend.repeat.next") }}</span>
        <span v-if="times.length === 0" data-no-next-time>{{ translate("automation.frontend.repeat.no_next") }}</span>
        <ol v-else class="contents">
            <NextTime v-for="time in times" :key="time.at" :time="time" :timezone="trigger.timezone" />
        </ol>
    </div>
</template>
