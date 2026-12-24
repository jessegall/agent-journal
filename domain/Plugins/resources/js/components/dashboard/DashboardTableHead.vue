<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { DashboardColumnData } from "@generated/types/plugins";

/**
 * The label of a column, which sorts the table by it when it may.
 */

// ----------[ Setup ]----------

defineProps<{
    column: DashboardColumnData;
    isSortable: boolean;
    order: "ascending" | "descending" | "none";
}>();

const emit = defineEmits<{
    sort: [];
}>();
</script>

<template>
    <th
        scope="col"
        class="h-8 px-3 text-small font-medium whitespace-nowrap text-text-3 first:pl-0"
        :class="column.type === 'number' || column.type === 'date' ? 'text-right' : 'text-left'"
        :aria-sort="order"
    >
        <template v-if="isSortable">
            <BaseButton
                class="inline-flex items-center gap-1 rounded-control hover:text-text focus-visible:outline-2 focus-visible:outline-focus"
                :class="{ 'text-text': order !== 'none' }"
                :data-dashboard-sort="column.key"
                @click="emit('sort')"
            >
                <span>{{ column.label }}</span>
                <Icon
                    :name="order === 'ascending' ? 'slide-up' : 'chevron-down'"
                    :size="12"
                    :class="{ 'opacity-40': order === 'none' }"
                />
            </BaseButton>
        </template>
        <template v-else>{{ column.label }}</template>
    </th>
</template>
