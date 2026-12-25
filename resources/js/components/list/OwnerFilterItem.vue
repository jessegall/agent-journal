<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { ListOwnerChoiceData } from "@/generated/types/core";

/**
 * One chat a list can be narrowed to: the mark of its agent, the agent beside its name and how many records it holds.
 */

// ----------[ Setup ]----------

defineProps<{
    choice: ListOwnerChoiceData;
}>();
</script>

<template>
    <MenuItem radio :checked="choice.isCurrent" data-owner-choice>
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
