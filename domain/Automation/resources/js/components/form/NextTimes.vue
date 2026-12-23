<script setup lang="ts">
import FieldLabel from "@components/form/FieldLabel.vue";
import { translate } from "@shared/translate";
import type { TimeTriggerData } from "@generated/types/automation";
import { useNextTimes } from "../../composables/useNextTimes";
import NextTime from "./NextTime.vue";

/**
 * The next three times of a time that is not saved yet, on the clock of its own time zone, with the ones the clock
 * change moves. It shows nothing while the form is not complete.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    trigger: TimeTriggerData;
}>();

// ----------[ Composables ]----------

const { times } = useNextTimes(() => props.trigger);
</script>

<template>
    <template v-if="times">
        <div class="flex flex-col" role="status" data-next-times>
            <FieldLabel>{{ translate("automation.frontend.repeat.next") }}</FieldLabel>
            <template v-if="times.length > 0">
                <ol class="flex flex-col gap-1 text-small text-text-2 tabular-nums">
                    <template v-for="time in times" :key="time.at">
                        <NextTime :time="time" :timezone="trigger.timezone" />
                    </template>
                </ol>
            </template>
            <template v-else>
                <p class="text-small text-text-3" data-no-next-time>
                    {{ translate("automation.frontend.repeat.no_next") }}
                </p>
            </template>
        </div>
    </template>
</template>
