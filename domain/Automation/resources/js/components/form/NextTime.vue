<script setup lang="ts">
import { computed } from "vue";
import { SCREEN_LANGUAGE } from "@shared/format";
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

const shownTime = computed(() => {
    const at = new Date(props.time.at);
    const timeZone = props.timezone;
    const day = at.toLocaleDateString(SCREEN_LANGUAGE, { weekday: "short", day: "numeric", month: "short", timeZone });

    return `${day} ${at.toLocaleTimeString(SCREEN_LANGUAGE, { hour: "2-digit", minute: "2-digit", timeZone })}`;
});
</script>

<template>
    <li class="flex gap-2" data-next-time>
        <time :datetime="time.at">{{ shownTime }}</time>
        <template v-if="time.isMoved">
            <span class="text-text-3" data-next-time-moved>{{ translate("automation.frontend.repeat.moved") }}</span>
        </template>
    </li>
</template>
