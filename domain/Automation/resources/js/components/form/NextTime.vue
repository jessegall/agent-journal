<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";
import type { NextTimeData } from "@generated/types/automation";

/**
 * One time to come, on the clock of the time zone, and whether the clock change moves it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    time: NextTimeData;
    timezone: string;
}>();

// ----------[ Computed ]----------

const shownTime = computed(() =>
    new Date(props.time.at).toLocaleString(undefined, {
        weekday: "short",
        day: "numeric",
        month: "short",
        hour: "2-digit",
        minute: "2-digit",
        timeZone: props.timezone,
    }),
);
</script>

<template>
    <li class="flex gap-2" data-next-time>
        <time :datetime="time.at">{{ shownTime }}</time>
        <template v-if="time.isMoved">
            <span class="text-text-3" data-next-time-moved>{{ translate("automation.frontend.repeat.moved") }}</span>
        </template>
    </li>
</template>
