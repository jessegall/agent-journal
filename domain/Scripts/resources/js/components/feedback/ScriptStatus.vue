<script setup lang="ts">
import { computed } from "vue";
import { translate } from "@shared/translate";

/**
 * How the script that is typed stands: its problems, or whether it is kept in this browser and saved.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    problemCount: number;
    isKeptHere: boolean;
    isChanged: boolean;
}>();

// ----------[ Computed ]----------

const status = computed(() => {
    if (props.problemCount > 0) return { text: problemCountText(), look: "text-danger" };
    if (!props.isKeptHere) return { text: translate("scripts.frontend.reader.not_kept_here"), look: "text-danger" };
    if (props.isChanged) return { text: translate("scripts.frontend.reader.not_saved_yet"), look: "text-text-3" };

    return { text: translate("scripts.frontend.reader.saved"), look: "text-tone-good" };
});

// ----------[ Methods ]----------

function problemCountText(): string {
    if (props.problemCount === 1) return translate("scripts.frontend.reader.one_problem");

    return translate("scripts.frontend.reader.problems.count", { count: props.problemCount });
}
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-small" :class="status.look" role="status" data-script-status>
        <span class="size-1.75 rounded-full bg-current" aria-hidden="true" />
        {{ status.text }}
    </span>
</template>
