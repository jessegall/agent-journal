<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ListRow from "@library/ListRow";
import type { PublicationCard } from "@generated/types/documents";

/**
 * One document or report in the library: its number and title, then its project, or Global for one of no project,
 * or the line a search found it by; opening it in the reader, where its actions are.
 */
const props = defineProps<{
    card: PublicationCard;
    project: string | null;
    kind: "doc" | "report";
    href: string;
    selected: boolean;
}>();

// The line a search found the record by, or its project when it was not searched for.
function summary(): string {
    return props.card.excerpt !== undefined && props.card.foundIn !== undefined
        ? `${props.card.foundIn}: ${props.card.excerpt}`
        : props.project ?? "Global";
}
</script>

<template>
    <Link :href="href" class="block min-w-0 flex-1" preserve-scroll preserve-state>
        <ListRow variant="two" opens :selected="selected" :data-library-row="`${kind}-${card.number}`">
            <template #title>{{ kind }} {{ card.number }} · {{ card.title }}</template>
            <template #subline>{{ summary() }}</template>
        </ListRow>
    </Link>
</template>
