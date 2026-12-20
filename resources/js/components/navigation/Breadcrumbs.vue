<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { translate } from "@shared/translate";
import type { BreadcrumbData } from "@/generated/types/core";
import BreadcrumbBack from "./BreadcrumbBack.vue";
import BreadcrumbItem from "./BreadcrumbItem.vue";
import BreadcrumbLink from "./BreadcrumbLink.vue";
import BreadcrumbMenu from "./BreadcrumbMenu.vue";

/**
 * Where the open page stands: a link to each page above it and its own name at the end. A long path has its middle behind
 * three dots, and a phone shows only the way to the page above. A page that draws its own name in the slot keeps it there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    steps: BreadcrumbData[];
    title: string;
}>();

const SHOWN_WHOLE = 2;

// ----------[ Computed ]----------

const first = computed(() => props.steps[0]);
const above = computed(() => props.steps.at(-1));
const isLong = computed(() => props.steps.length > SHOWN_WHOLE);
const between = computed(() => (isLong.value ? props.steps.slice(1, -1) : []));
const last = computed(() => (props.steps.length > 1 ? props.steps.slice(-1) : []));
</script>

<template>
    <nav class="flex min-w-0 items-center text-body" :aria-label="translate('core.frontend.navigation.path')">
        <template v-if="above && !$slots.default">
            <BreadcrumbBack v-bind="above" class="sm:hidden" />
        </template>
        <template v-else-if="above">
            <IconButton icon="back" size="lg" round :label="above.label" :href="above.href" class="-ml-2 sm:hidden" />
        </template>
        <ol class="m-0 flex min-w-0 list-none items-center gap-2 p-0">
            <template v-if="first">
                <BreadcrumbItem class="max-sm:hidden"><BreadcrumbLink v-bind="first" /></BreadcrumbItem>
            </template>
            <template v-if="isLong">
                <BreadcrumbItem class="max-sm:hidden">
                    <BreadcrumbMenu :steps="between" :label="translate('core.frontend.navigation.steps_between')" />
                </BreadcrumbItem>
            </template>
            <template v-for="step in last" :key="step.href">
                <BreadcrumbItem class="max-sm:hidden"><BreadcrumbLink v-bind="step" /></BreadcrumbItem>
            </template>
            <li
                class="min-w-0 truncate font-medium text-text"
                :class="{ 'max-sm:hidden': !$slots.default }"
                aria-current="page"
                :title="title"
            >
                <slot>{{ title }}</slot>
            </li>
        </ol>
    </nav>
</template>
