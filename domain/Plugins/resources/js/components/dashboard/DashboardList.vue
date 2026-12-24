<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { DashboardListBlockData } from "@generated/types/plugins";
import { useDashboardLink } from "../../composables/dashboardLinks";
import DashboardPart from "./DashboardPart.vue";
import DashboardSign from "./DashboardSign.vue";

/**
 * Lines with a title, a note and a sign; one that opens a page is a link.
 */

// ----------[ Setup ]----------

defineProps<{
    block: DashboardListBlockData;
}>();

// ----------[ Composables ]----------

const linkTo = useDashboardLink();
</script>

<template>
    <DashboardPart :title="block.title">
        <ul class="m-0 flex list-none flex-col p-0">
            <template v-for="(item, index) in block.items" :key="index">
                <li class="border-b border-line">
                    <component
                        :is="item.open === null ? 'div' : Link"
                        :href="item.open === null ? undefined : linkTo(item.open)"
                        class="-mx-2 grid min-h-9 grid-cols-[14px_minmax(0,1fr)_minmax(0,auto)_16px] items-center gap-2.5 rounded-control px-2 text-body"
                        :class="{
                            'hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus': item.open !== null,
                        }"
                        data-dashboard-line
                    >
                        <span class="flex"><DashboardSign :tone="item.tone" /></span>
                        <span class="truncate text-text" :title="item.title">{{ item.title }}</span>
                        <span class="truncate text-small text-text-3">{{ item.note }}</span>
                        <span class="flex text-text-3">
                            <template v-if="item.open !== null"><Icon name="chevron" :size="14" /></template>
                        </span>
                    </component>
                </li>
            </template>
        </ul>
    </DashboardPart>
</template>
