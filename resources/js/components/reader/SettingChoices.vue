<script setup lang="ts">
import LevelMark from "@components/display/LevelMark.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { ReaderSettingData } from "@/generated/types/core";

/**
 * The values of a setting as the items of its menu, the one with the current label chosen; choosing another saves it at
 * once.
 */

// ----------[ Setup ]----------

defineProps<{
    setting: ReaderSettingData;
    current?: string;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <template v-for="choice in setting.choices" :key="choice.label">
        <MenuItem radio :checked="choice.label === current" @click="choose(choice.action, undefined, setting.title)">
            <template v-if="setting.mark" #leading>
                <LevelMark :mark="setting.mark" :level="choice.level" />
            </template>
            {{ choice.label }}
            <template v-if="choice.line">
                <span class="block truncate text-small text-text-3">{{ choice.line }}</span>
            </template>
        </MenuItem>
    </template>
</template>
