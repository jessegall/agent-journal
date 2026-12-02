<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ListRow from "@library/ListRow";
import StateBadge from "@library/StateBadge";
import type { PublicationCard } from "@generated/types/documents";

/**
 * One document or report in the library: its number and title, the line a search found in it or its abstract, and
 * its project, opening it in the reader.
 */
const props = defineProps<{
    card: PublicationCard;
    project: string | null;
    kind: "doc" | "report";
    href: string;
    selected: boolean;
}>();

// The line a search found the record by, or its abstract when it was not searched for.
function summary(): string {
    return props.card.excerpt !== undefined && props.card.foundIn !== undefined
        ? `${props.card.foundIn}: ${props.card.excerpt}`
        : props.card.abstract;
}
</script>

<template>
    <Link :href="href" class="block flex-1" preserve-scroll preserve-state>
        <ListRow variant="two" opens :selected="selected" :data-library-row="`${kind}-${card.number}`">
            <template #title>{{ kind }} {{ card.number }} · {{ card.title }}</template>
            <template #subline>{{ summary() }}</template>
            <template #trail>
                <template v-if="project"><StateBadge :label="project" tone="quiet" outlined /></template>
            </template>
        </ListRow>
    </Link>
</template>
