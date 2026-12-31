<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FilterMenuChoices from "@components/list/FilterMenuChoices.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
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
        <Menu
            :label="chosen ? `${filters.filterLabel}: ${chosen}` : filters.filterLabel"
            :look="chosen ? 'chosen' : 'icon'"
        >
            <template #trigger>
                <Icon name="filter" :size="chosen ? 14 : 16" />
                <template v-if="chosen">
                    <span class="max-w-30 truncate sm:max-w-64" data-chosen-filter>{{ chosen }}</span>
                </template>
            </template>
            <FilterMenuChoices :filters="filters" @choose="choose" />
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
