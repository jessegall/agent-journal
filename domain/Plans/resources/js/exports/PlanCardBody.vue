<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { PlanCardData } from "@generated/types/plans";

/**
 * What stands under a plan's title on its card: a thin bar of how far it is, then what is done, the task that goes on and
 * the one that is next.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: PlanCardData;
}>();

// ----------[ Computed ]----------

const percent = computed(() => Math.round((props.card.finishedTaskCount / props.card.taskCount) * 100));
</script>

<template>
    <template v-if="card.taskCount">
        <div class="flex flex-col gap-2.5 px-3 pt-0.5 pb-3 text-body text-text">
            <div
                class="h-1 overflow-hidden rounded-full bg-bar-track"
                role="meter"
                :aria-label="card.label"
                :aria-valuenow="card.finishedTaskCount"
                aria-valuemin="0"
                :aria-valuemax="card.taskCount"
            >
                <div
                    class="h-full rounded-full bg-text-2 transition-[width] duration-(--duration-pop) ease-journal motion-reduce:transition-none"
                    :style="{ width: `${percent}%` }"
                    data-plan-card-bar
                />
            </div>
            <ul class="flex flex-col gap-1.5">
                <li class="flex items-start gap-2">
                    <Icon name="tick" :size="16" class="mt-0.5 text-text-3" />
                    <span data-plan-card-done>{{ card.doneLine }}</span>
                </li>
                <template v-if="card.currentTask">
                    <li class="flex items-start gap-2">
                        <Icon name="todos" :size="16" state="working" class="mt-0.5" />
                        <span class="min-w-0 wrap-anywhere" data-plan-card-current>{{ card.currentTask }}</span>
                    </li>
                </template>
                <template v-if="card.nextTask">
                    <li class="flex items-start gap-2 text-text-3">
                        <Icon name="todos" :size="16" state="open" class="mt-0.5" />
                        <span class="min-w-0 wrap-anywhere" data-plan-card-next>{{ card.nextTask }}</span>
                    </li>
                </template>
            </ul>
        </div>
    </template>
</template>
