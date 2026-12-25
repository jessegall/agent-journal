<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FilterChoiceItems from "@components/list/FilterChoiceItems.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import OwnerFilterItems from "@components/list/OwnerFilterItems.vue";
import type { ListFiltersData, PageLinkData } from "@/generated/types/core";
import { readPropsAt } from "@shared/partialReloads";

/**
 * A list's filters behind one button, with how many records each holds. The first choice is no filter; while another is
 * on, the button holds its name and a cross that takes it off. What else a list is narrowed by stands below, each under
 * its title, or in a menu of its own when its choices can be searched, as the chats do.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    filters: ListFiltersData;
    only?: string[];
}>();

// ----------[ Computed ]----------

const chosen = computed(() =>
    everyChoice()
        .flatMap((choices) => choices.slice(1))
        .filter((filter) => filter.isCurrent)
        .map((filter) => filter.label)
        .join(" · "),
);

const triggerLook = computed(() =>
    chosen.value
        ? "h-7 gap-1.5 rounded-l-full bg-sel pr-0.5 pl-2 text-small text-text"
        : "size-7 justify-center rounded-full text-text-3 hover:bg-hover hover:text-text aria-expanded:bg-sel aria-expanded:text-text",
);

// ----------[ Methods ]----------

function everyChoice(): Pick<PageLinkData, "label" | "isCurrent">[][] {
    const { choices, groups, owners } = props.filters;

    return [choices, ...groups.map((group) => group.choices), owners?.choices ?? []];
}

function choose(href: string): void {
    readPropsAt(href, {}, { preserveScroll: true, only: props.only });
}
</script>

<template>
    <div class="flex flex-none items-center" data-page-filters>
        <Menu :label="chosen ? `${filters.filterLabel}: ${chosen}` : filters.filterLabel" :trigger-class="triggerLook">
            <template #trigger>
                <Icon name="filter" :size="chosen ? 14 : 16" />
                <template v-if="chosen">
                    <span class="max-w-30 truncate sm:max-w-64" data-chosen-filter>{{ chosen }}</span>
                </template>
            </template>
            <template v-for="filter in filters.choices" :key="filter.label">
                <MenuItem radio :checked="filter.isCurrent" @click="choose(filter.href)">
                    {{ filter.label }}
                    <template v-if="filter.count !== undefined" #trailing>
                        <span class="tabular-nums" data-filter-count>{{ filter.count }}</span>
                    </template>
                </MenuItem>
            </template>
            <template v-for="(group, index) in filters.groups" :key="group.title">
                <template v-if="index > 0 || filters.choices.length > 0">
                    <MenuSeparator />
                </template>
                <template v-if="group.searchHint">
                    <FilterChoiceItems :group="group" :search-label="group.searchHint" @choose="choose" />
                </template>
                <template v-else>
                    <MenuGroup :label="group.title">
                        <template v-for="filter in group.choices" :key="filter.href">
                            <MenuItem radio :checked="filter.isCurrent" @click="choose(filter.href)">
                                {{ filter.label }}
                            </MenuItem>
                        </template>
                    </MenuGroup>
                </template>
            </template>
            <template v-if="filters.owners">
                <template v-if="filters.choices.length > 0 || filters.groups.length > 0"><MenuSeparator /></template>
                <OwnerFilterItems :filter="filters.owners" @choose="choose" />
            </template>
        </Menu>
        <template v-if="chosen">
            <BaseButton
                :aria-label="filters.removeLabel"
                :title="filters.removeLabel"
                class="grid h-7 w-6.5 place-items-center rounded-r-full bg-sel text-text-3 hover:text-text"
                data-remove-filter
                @click="choose(filters.clearHref)"
            >
                <Icon name="close" :size="12" />
            </BaseButton>
        </template>
    </div>
</template>
