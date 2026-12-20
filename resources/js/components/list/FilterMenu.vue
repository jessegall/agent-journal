<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { ListFiltersData, PageLinkData } from "@/generated/types/core";

/**
 * A list's filters behind one button, with how many records each holds. The first choice is no filter; while another is
 * on, the button holds its name and a cross that takes it off.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    filters: ListFiltersData;
    only?: string[];
}>();

// ----------[ Computed ]----------

const chosen = computed(() => props.filters.choices.slice(1).find((filter) => filter.isCurrent));

const triggerLook = computed(() =>
    chosen.value
        ? "h-7 gap-1.5 rounded-l-full bg-sel pr-0.5 pl-2 text-small text-text"
        : "size-7 justify-center rounded-full text-text-3 hover:bg-hover hover:text-text aria-expanded:bg-sel aria-expanded:text-text",
);

// ----------[ Methods ]----------

function choose(filter: PageLinkData): void {
    router.get(filter.href, {}, { preserveState: true, preserveScroll: true, replace: true, only: props.only });
}
</script>

<template>
    <div class="flex flex-none items-center" data-page-filters>
        <Menu
            :label="chosen ? `${filters.filterLabel}: ${chosen.label}` : filters.filterLabel"
            :trigger-class="triggerLook"
        >
            <template #trigger>
                <Icon name="filter" :size="chosen ? 14 : 16" />
                <template v-if="chosen">
                    <span data-chosen-filter>{{ chosen.label }}</span>
                </template>
            </template>
            <template v-for="filter in filters.choices" :key="filter.label">
                <MenuItem radio :checked="filter.isCurrent" @click="choose(filter)">
                    {{ filter.label }}
                    <template v-if="filter.count !== undefined" #trailing>
                        <span class="tabular-nums" data-filter-count>{{ filter.count }}</span>
                    </template>
                </MenuItem>
            </template>
        </Menu>
        <template v-if="chosen">
            <BaseButton
                :aria-label="filters.removeLabel"
                :title="filters.removeLabel"
                class="grid h-7 w-6.5 place-items-center rounded-r-full bg-sel text-text-3 hover:text-text"
                data-remove-filter
                @click="choose(filters.choices[0])"
            >
                <Icon name="close" :size="12" />
            </BaseButton>
        </template>
    </div>
</template>
