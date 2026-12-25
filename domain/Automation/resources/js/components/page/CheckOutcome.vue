<script setup lang="ts">
import { computed } from "vue";
import type { ChatAutomationData, CheckStatus } from "@generated/types/automation";
import { shortMoment } from "@shared/format";
import { useNow } from "@shared/useNow";
import CheckOutput from "../history/CheckOutput.vue";

/**
 * How a check ended and when, with what it printed, and why when it did not pass.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    check: NonNullable<ChatAutomationData["check"]>;
}>();

const TONES: Record<CheckStatus, string> = {
    running: "text-text-3",
    passing: "text-tone-good",
    failing: "text-danger-text",
    could_not_run: "text-tone-warn",
    waiting: "text-text-3",
};

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const tone = computed(() => (props.check.status === null ? "text-text-3" : TONES[props.check.status]));
const reason = computed(() => (props.check.status === "passing" ? "" : props.check.reason));
</script>

<template>
    <template v-if="check.status">
        <p class="m-0 text-small tabular-nums" :class="tone" data-check-outcome>
            {{ check.label }}
            <template v-if="check.at">
                <time :datetime="check.at">{{ shortMoment(check.at, now) }}</time>
            </template>
        </p>
    </template>
    <CheckOutput :output="check.output" :reason="reason" />
</template>
