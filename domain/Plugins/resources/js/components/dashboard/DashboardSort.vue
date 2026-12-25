<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { DashboardColumnData } from "@generated/types/plugins";
import { translate } from "@shared/translate";

/**
 * The button that sorts a table without room for its columns: it names the column the table is sorted by. The same column
 * once more turns the order.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    columns: DashboardColumnData[];
    sorted: DashboardColumnData | null;
}>();

const emit = defineEmits<{
    sort: [column: DashboardColumnData];
}>();

// ----------[ Computed ]----------

const word = computed(() => props.sorted?.label ?? translate("plugins.frontend.dashboard.sort"));
</script>

<template>
    <Menu
        :label="translate('plugins.frontend.dashboard.sort')"
        sheet-on-phone
        trigger-class="h-7 gap-1.5 rounded-control px-1.5 text-body font-normal text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:h-11"
        data-dashboard-sort-menu
    >
        <template #trigger>
            <Icon name="account-caret" :size="12" class="text-text-3" />
            {{ word }}
        </template>
        <template v-for="column in columns" :key="column.key">
            <MenuItem
                :checked="column.key === sorted?.key"
                radio
                :data-dashboard-sort-by="column.key"
                @click="emit('sort', column)"
            >
                {{ column.label }}
            </MenuItem>
        </template>
    </Menu>
</template>
