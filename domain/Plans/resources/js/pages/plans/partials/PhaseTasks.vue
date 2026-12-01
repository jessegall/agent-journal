<script setup lang="ts">
import { computed } from "vue";
import type { PhaseTaskPageData } from "@generated/types/plans";
import PhaseTaskList from "./PhaseTaskList.vue";
import { usePhasePages } from "../../../usePhasePages";

/**
 * A phase's tasks a page at a time: Load more appends the next page and keeps the rows shown, and Retry reads a failed
 * page again.
 */
const props = defineProps<{ number: string; tasks: PhaseTaskPageData }>();
// A new object per answer, so the pages see each reload as a new page of tasks.
const data = computed(() => ({ ...props }));

const { phases: pages, loadMore, retry } = usePhasePages(() => data.value.tasks, false);
</script>

<template>
    <template v-for="phasePages in [pages.get(data.number)]">
        <template v-if="phasePages !== undefined">
            <PhaseTaskList
                :pages="phasePages"
                :phase-name="`phase ${data.number}`"
                @load-more="loadMore(data.number)"
                @retry="retry(data.number)"
            />
        </template>
    </template>
</template>
