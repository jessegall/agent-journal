<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Chip from "@library/Chip";
import ListRow from "@library/ListRow";
import ProgressMeter from "@library/ProgressMeter";
import StateBadge from "@library/StateBadge";
import type { PlanCardData } from "@generated/types/plans";

/**
 * One plan in the list: its number and title, its project, whether it was cancelled, and how many of its tasks are
 * finished, opening the plan in the reader.
 */
defineProps<{ card: PlanCardData; project: string | null; href: string; selected: boolean }>();
</script>

<template>
    <Link :href="href" class="block" preserve-scroll>
        <ListRow opens :selected="selected" :data-plan-row="card.number">
            <template #lead
                ><span class="text-text-3">{{ card.number }}</span></template
            >
            <template #title>{{ card.title }}</template>
            <template #trail>
                <template v-if="project"><Chip variant="faint">{{ project }}</Chip></template>
                <template v-if="card.status === 'cancelled'"><StateBadge label="Cancelled" tone="quiet" /></template>
                <template v-if="card.totalTasks === 0">
                    <span class="text-small text-text-3">No tasks</span>
                </template>
                <template v-else>
                    <ProgressMeter
                        :label="`Plan ${card.number}`"
                        :completed="card.finishedTasks"
                        :total="card.totalTasks"
                    />
                </template>
            </template>
        </ListRow>
    </Link>
</template>
