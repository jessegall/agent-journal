<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ListRow from "@components/list/ListRow.vue";

/**
 * One item of a list that opens its own page: its title and subline as a two-line row, its status at the end.
 */
defineProps<{ href: string; status: string; compact?: boolean }>();
</script>

<template>
    <li>
        <Link :href="href" class="block">
            <ListRow :variant="compact ? 'single' : 'two'" static opens>
                <template #title><slot name="title" /></template>
                <template v-if="$slots.subline" #subline><slot name="subline" /></template>
                <template #trail><span class="text-text-3">{{ status }}</span></template>
            </ListRow>
        </Link>
    </li>
</template>
