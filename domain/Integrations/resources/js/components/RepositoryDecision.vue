<script setup lang="ts">
import { computed } from "vue";
import type { RepositoryDecisionData } from "@generated/types/integrations";
import DecisionAnswers from "./DecisionAnswers.vue";

/**
 * The repositories somebody wants to reach with an account, each with its answers. A single one has them on the last line,
 * several have one line each and answers for all of them below.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    decision: RepositoryDecisionData;
}>();

// ----------[ Computed ]----------

const isSingle = computed(() => props.decision.repositories.length === 1);

const lastAnswers = computed(() =>
    isSingle.value ? props.decision.repositories[0].answers : props.decision.answersForAll,
);
</script>

<template>
    <div class="flex flex-col gap-2.5" data-repository-decision>
        <ul class="m-0 list-none divide-y divide-line p-0">
            <template v-for="item in decision.repositories" :key="item.repository">
                <li
                    class="flex flex-wrap items-center gap-x-3 gap-y-2"
                    :class="{ 'py-2': !isSingle }"
                    :data-requested-repository="item.repository"
                >
                    <span class="min-w-40 flex-1">
                        <span class="block text-body wrap-anywhere text-text">{{ item.repository }}</span>
                        <span class="block text-small text-text-3">{{ item.line }}</span>
                    </span>
                    <template v-if="!isSingle">
                        <DecisionAnswers :answers="item.answers" />
                    </template>
                </li>
            </template>
        </ul>
        <div class="flex flex-wrap items-center gap-2">
            <span class="min-w-40 flex-1 text-small text-text-2">{{ decision.consequence }}</span>
            <DecisionAnswers :answers="lastAnswers" has-main />
        </div>
    </div>
</template>
