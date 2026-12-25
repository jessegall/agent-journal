<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import { useDashboardLink } from "../../composables/dashboardLinks";

/**
 * One line of a block, in the columns given; one that opens a page of the dashboard is a link with an arrow behind it.
 */

// ----------[ Setup ]----------

defineProps<{
    opens: string | null;
    columns: string | string[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const linkTo = useDashboardLink();
</script>

<template>
    <li>
        <component
            :is="opens === null ? 'div' : Link"
            v-bind="$attrs"
            :href="opens === null ? undefined : linkTo(opens)"
            class="-mx-2 grid items-center rounded-control px-2 text-body"
            :class="[columns, { 'hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus': opens !== null }]"
        >
            <slot />
            <span class="flex text-text-3">
                <template v-if="opens"><Icon name="chevron" :size="14" /></template>
            </span>
        </component>
    </li>
</template>
