<script setup lang="ts">
import { computed, ref } from "vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import type { ListFilterGroupData } from "@/generated/types/core";

/**
 * The choices of one more property a list is narrowed by when there are many, such as its tags: in a menu beside that of
 * the filters, the first ones shown and every other found by its words.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    group: ListFilterGroupData;
    searchLabel: string;
}>();

defineEmits<{
    choose: [href: string];
}>();

/** How many choices stand in the menu while nothing is typed. */
const SHOWN_LIMIT = 12;

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const all = computed(() => props.group.choices[0]);
const others = computed(() => props.group.choices.slice(1));
const chosen = computed(() => others.value.find((choice) => choice.isCurrent)?.label);

const found = computed(() => {
    const wanted = words.value.trim().toLowerCase();

    if (wanted !== "") return others.value.filter((choice) => choice.label.toLowerCase().includes(wanted));

    return [all.value, ...others.value.filter((choice, index) => index < SHOWN_LIMIT || choice.isCurrent)];
});
</script>

<template>
    <MenuSubmenu :label="group.title" :note="chosen ?? all.label" data-filter-choices>
        <MenuSearch v-model="words" :label="searchLabel" />
        <div class="flex max-h-80 flex-col overflow-y-auto">
            <template v-for="choice in found" :key="choice.href">
                <MenuItem radio :checked="choice.isCurrent" @click="$emit('choose', choice.href)">
                    {{ choice.label }}
                    <template v-if="choice.count !== undefined" #trailing>
                        <span class="tabular-nums" data-filter-count>{{ choice.count }}</span>
                    </template>
                </MenuItem>
            </template>
        </div>
    </MenuSubmenu>
</template>
