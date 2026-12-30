<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { PlanCardData } from "@generated/types/plans";
import { Link } from "@inertiajs/vue3";
import { dateTime } from "@shared/format";
import PlanProgressBar from "../components/progress/PlanProgressBar.vue";
import PlanProgressLine from "../components/progress/PlanProgressLine.vue";

/**
 * What stands under a plan's title on its card: a thin bar of how far it is, then what is done, the task that goes on and
 * the one that is next. A plan approved by a yes given ahead says whose it was, when, and links what it was about.
 */

// ----------[ Setup ]----------

defineProps<{
    card: PlanCardData;
}>();
</script>

<template>
    <template v-if="card.progress.total">
        <div class="flex flex-col gap-2.5 px-3 pt-0.5 pb-3 text-body text-text">
            <PlanProgressBar class="h-1 text-text-2" :label="card.label" :progress="card.progress" />
            <ul class="flex flex-col gap-1.5">
                <li class="flex items-start gap-2">
                    <Icon name="tick" :size="16" class="mt-0.5 text-text-3" />
                    <PlanProgressLine :progress="card.progress" />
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
    <template v-if="card.yes">
        <p class="px-3 pb-3 text-body wrap-anywhere text-text-3" data-plan-card-yes>
            {{ card.yes.label }} · {{ dateTime(card.yes.approvedAt) }}
            <template v-if="card.yes.title">
                <span class="block">
                    {{ card.yes.recordLabel }}
                    <template v-if="card.yes.href">
                        <Link :href="card.yes.href" class="underline">{{ card.yes.title }}</Link>
                    </template>
                    <template v-else>
                        <span>{{ card.yes.title }}</span>
                    </template>
                </span>
            </template>
            <template v-if="card.yes.withdrawnAt">
                <span class="block" data-plan-card-taken-back>
                    {{ card.yes.takenBackLabel }} · {{ dateTime(card.yes.withdrawnAt) }}
                </span>
            </template>
        </p>
    </template>
</template>
