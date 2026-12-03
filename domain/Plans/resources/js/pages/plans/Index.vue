<script setup lang="ts">
import { computed } from "vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import { provideHostProp } from "@shared/hostProp";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { PlansPage } from "@generated/types/plans";
import PhaseDetail from "./partials/PhaseDetail.vue";
import PlanDetail from "./partials/PlanDetail.vue";
import PlanTaskDetail from "./partials/PlanTaskDetail.vue";

/**
 * The plans as their page object lays them out; a plan, one of its phases or one of its tasks opens in the reader.
 */
const props = defineProps<PlansPage>();

provideRecordQuery(["reader"]);
// The reader is what a form drawn in it changes, such as starting or finishing the plan: it reloads after one sends.
provideHostProp("reader");

const isOpen = computed(() => Boolean(props.reader || props.phase || props.planTask));
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="isOpen" data-plans>
        <template v-if="reader" #reader><PlanDetail :key="reader.card.number" :view="reader" /></template>
        <template v-else-if="phase" #reader>
            <PhaseDetail :key="`${phase.planNumber}-${phase.number}`" :phase="phase" />
        </template>
        <template v-else-if="planTask" #reader><PlanTaskDetail :task="planTask" /></template>
    </ListPageLayout>
</template>
