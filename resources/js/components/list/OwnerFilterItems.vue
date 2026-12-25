<script setup lang="ts">
import { computed, ref } from "vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import type { ListOwnerChoiceData, ListOwnerFilterData } from "@/generated/types/core";

/**
 * The chats a list can be narrowed to, in a menu beside that of its filters: each with the mark of its agent, the agent
 * beside its name and how many records it holds. The words at the top find one by either name.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    filter: ListOwnerFilterData;
}>();

defineEmits<{
    choose: [href: string];
}>();

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const chosen = computed(() => props.filter.choices.slice(1).find((choice) => choice.isCurrent)?.label);

const found = computed(() => {
    const wanted = words.value.trim().toLowerCase();

    if (wanted === "") return props.filter.choices;

    return props.filter.choices.slice(1).filter((choice) => namesOf(choice).includes(wanted));
});

// ----------[ Methods ]----------

function namesOf(choice: ListOwnerChoiceData): string {
    return `${choice.label} ${choice.detail ?? ""}`.toLowerCase();
}
</script>

<template>
    <MenuSubmenu :label="filter.title" :note="chosen ?? filter.allLabel" icon="speech">
        <MenuSearch v-model="words" :label="filter.searchLabel" />
        <div class="flex max-h-80 flex-col overflow-y-auto">
            <template v-for="choice in found" :key="choice.href">
                <MenuItem radio :checked="choice.isCurrent" data-owner-choice @click="$emit('choose', choice.href)">
                    <template v-if="choice.mark || choice.icon" #leading>
                        <template v-if="choice.mark"><DriverIcon :mark="choice.mark" :size="14" /></template>
                        <template v-else-if="choice.icon"><Icon :name="choice.icon" :size="14" /></template>
                    </template>
                    {{ choice.label }}
                    <template v-if="choice.detail">
                        <span class="ml-1 font-normal text-text-3">{{ choice.detail }}</span>
                    </template>
                    <template #trailing>
                        <span class="tabular-nums" data-filter-count>{{ choice.count }}</span>
                    </template>
                </MenuItem>
            </template>
        </div>
    </MenuSubmenu>
</template>
