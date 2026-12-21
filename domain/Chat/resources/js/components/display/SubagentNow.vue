<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Icon from "@components/icon/Icon.vue";
import { runTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { SubagentNowData } from "@generated/types/chat";

/**
 * What a subagent does now, in a box: the last it wrote, and on one line the tool it uses with how long that runs, or
 * why it is still. A screen reader is given a change twice a minute at most.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    now: SubagentNowData;
}>();

const SECOND = 1000;

// ----------[ State ]----------

const clock = ref(Date.now());
const spoken = ref(props.now.line);
let timer: number | undefined;

// ----------[ Composables ]----------

const halfMinute = useNow();

// ----------[ Computed ]----------

const elapsed = computed(() => {
    if (props.now.runningSince === null) return null;

    return runTime(Math.max(0, clock.value - Date.parse(props.now.runningSince)));
});

// ----------[ Watchers ]----------

watch(halfMinute, () => (spoken.value = props.now.line));

// ----------[ Lifecycle ]----------

onMounted(() => (timer = window.setInterval(() => (clock.value = Date.now()), SECOND)));
onBeforeUnmount(() => window.clearInterval(timer));
</script>

<template>
    <section
        class="mx-6 mt-3 rounded-card border border-line bg-bg-2 px-3 py-2.25 text-field"
        data-subagent-now
        :data-status="now.status"
    >
        <template v-if="now.text">
            <p class="mb-0.75 line-clamp-3 [overflow-wrap:anywhere] text-text" v-text="now.text" />
        </template>
        <p class="flex min-h-5 items-center gap-1.75" :class="now.text ? 'text-small text-text-3' : 'text-text'">
            <Icon :name="now.icon" :size="13" class="flex-none text-text-3" />
            <span class="min-w-0 flex-1" :class="{ truncate: now.status === 'running' }">{{ now.line }}</span>
            <template v-if="elapsed">
                <span class="flex-none text-small text-text-3 tabular-nums" data-subagent-now-time>{{ elapsed }}</span>
            </template>
        </p>
        <span class="sr-only" role="status">{{ spoken }}</span>
    </section>
</template>
