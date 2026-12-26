<script setup lang="ts">
import { computed } from "vue";
import ActionCard from "@components/list/ActionCard.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { WayData } from "@/generated/types/core";

/**
 * The ways to add something on a start or landing page, up to three to a row, and four as two rows of two: each a card
 * with its icon, title and a line on what it does, which runs its action. Stacked cards stand their icon above the words,
 * for a start page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    ways: readonly WayData[];
    stacked?: boolean;
}>();

// ----------[ Composables ]----------

const { linkOf, choose } = useHostedActions();

// ----------[ Computed ]----------

const hasThreeColumns = computed(() => props.ways.length > 2 && props.ways.length !== 4);

// ----------[ Methods ]----------

function press(event: Event, way: WayData): void {
    if (linkOf(way.action) !== undefined) return;

    event.preventDefault();
    choose(way.action);
}
</script>

<template>
    <div class="@container" data-way-cards>
        <div class="grid grid-cols-1 gap-3" :class="hasThreeColumns ? '@xl:grid-cols-3' : '@xl:grid-cols-2'">
            <template v-for="way in ways" :key="way.title">
                <ActionCard
                    :icon="way.icon"
                    :title="way.title"
                    :line="way.line"
                    :stacked="stacked"
                    :href="linkOf(way.action)"
                    :data-way-card="way.title"
                    @click="press($event, way)"
                />
            </template>
        </div>
    </div>
</template>
