<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ListRow from "@library/ListRow";

/**
 * One item of a list that opens its own page: its title and subline as a two-line row, its status at the end.
 */
defineProps<{ href: string; status: string }>();
</script>

<template>
    <li>
        <Link :href="href" class="block">
            <ListRow variant="two" opens>
                <template #title><slot name="title" /></template>
                <template #subline><slot name="subline" /></template>
                <template #trail><span class="text-text-3">{{ status }}</span></template>
            </ListRow>
        </Link>
    </li>
</template>
