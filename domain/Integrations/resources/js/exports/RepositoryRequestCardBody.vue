<script setup lang="ts">
import type { RepositoryRequestCardData } from "@generated/types/integrations";
import RepositoryDecision from "../components/RepositoryDecision.vue";

/**
 * What stands under the title of refused repositories on their card: the answers there are, and those that were given.
 */

// ----------[ Setup ]----------

defineProps<{
    card: RepositoryRequestCardData;
}>();
</script>

<template>
    <template v-if="card.decision.repositories.length > 0">
        <div class="px-3 pt-0.5 pb-3" data-repository-request-body>
            <RepositoryDecision :decision="card.decision" />
        </div>
    </template>
    <template v-if="card.decision.answered.length > 0">
        <ul class="m-0 list-none px-3 pt-0.5 pb-3" data-answered-repositories>
            <template v-for="item in card.decision.answered" :key="item.repository">
                <li class="flex flex-wrap items-center gap-x-3">
                    <span class="min-w-40 flex-1 text-body wrap-anywhere text-text">{{ item.repository }}</span>
                    <span class="text-small text-text-3">{{ item.answer }}</span>
                </li>
            </template>
        </ul>
    </template>
</template>
