<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import CountedProgress from "./CountedProgress.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import Reader from "@components/reader/Reader.vue";
import TextLink from "@components/Text/TextLink.vue";
import { dateTime } from "@shared/format";
import { provideHostKey } from "@shared/hostKey";
import { provideRecordQuery } from "@shared/useRecordQuery";
import { plan as planRoute } from "@generated/routes/plans";
import type { PlanPhasePageTargetData } from "@generated/types/plans";
import { currentPhaseRule, progressText } from "../../../planStyles";
import PhaseTasks from "./PhaseTasks.vue";

/**
 * One phase beside the plans: where it sits in its plan, whether it is current, whether checks may run, its progress,
 * its latest check receipt and its tasks; a phase without tasks leads back to its plan.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: PlanPhasePageTargetData }>();
const phase = computed(() => props.target);
const planUrl = computed(() => planRoute.url(props.target.planNumber));

// A page of the phase's tasks, or a form drawn in it, reloads the phase.
provideRecordQuery(["target"]);
provideHostKey("target");
</script>

<template>
    <Reader :title="phase.title" data-phase-detail>
        <template #meta>Plan {{ phase.planNumber }}, phase {{ phase.number }}</template>
        <TextLink :href="planUrl">{{ phase.planTitle }}</TextLink>
        <FactList class="mt-3">
            <FactItem term="Can run checks">{{
                phase.canRunVerifications ? "Yes" : "Not yet: open or started tasks hold them"
            }}</FactItem>
        </FactList>
        <template v-if="phase.isCurrent">
            <p class="mt-3 text-small font-medium text-text-2">Current phase</p>
            <p class="text-small text-text-4">{{ currentPhaseRule }}</p>
        </template>
        <div class="mt-3">
            <CountedProgress
                :owner="`phase ${phase.number}`"
                :finished="phase.finishedTasks"
                :total="phase.totalTasks"
                :text="progressText(phase)"
            />
        </div>
        <p class="mt-3 text-small text-text-3" data-phase-receipt>
            <template v-if="phase.verificationReceipt">
                Check receipt: {{ phase.verificationReceipt.operation }}, {{ phase.verificationReceipt.outcome }},
                {{ phase.verificationReceipt.isAfterLastChange ? "after the last task change" : "before a later task change" }}
                (<time :datetime="phase.verificationReceipt.recordedAt">{{ dateTime(phase.verificationReceipt.recordedAt) }}</time
                >)
            </template>
            <template v-else>Check receipt: None yet</template>
        </p>
        <div class="mt-4"><PhaseTasks :key="phase.number" :number="phase.number" /></div>
        <template v-if="phase.totalTasks === 0">
            <IconButton icon="back" :href="planUrl" label="Back to its plan" class="mt-3" />
        </template>
    </Reader>
</template>
