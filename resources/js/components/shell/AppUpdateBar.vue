<script setup lang="ts">
import { usePage, usePoll } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import UpdateBar from "@components/feedback/UpdateBar.vue";
import type { UpdateBarData } from "@/generated/types/core";

/**
 * The update the journal works on, above every page: it reads the update again while it runs, through the restart that
 * ends it, and stays a few minutes after it finished or failed.
 */

// ----------[ Setup ]----------

const POLL_INTERVAL = 2000;

// ----------[ Composables ]----------

const page = usePage<{ updateBar?: UpdateBarData | null }>();
const barPoll = usePoll(POLL_INTERVAL, { only: ["updateBar"] }, { autoStart: false, background: "pause" });

// ----------[ Computed ]----------

const bar = computed(() => page.props.updateBar ?? null);

// ----------[ Watchers ]----------

watch(() => bar.value?.status === "working", followWorking, { immediate: true });

// ----------[ Methods ]----------

function followWorking(isWorking: boolean): void {
    if (isWorking) {
        barPoll.start();
    } else {
        barPoll.stop();
    }
}
</script>

<template>
    <UpdateBar v-if="bar" :bar="bar" data-app-update-bar />
</template>
