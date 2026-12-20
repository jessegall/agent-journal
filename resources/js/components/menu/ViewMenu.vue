<script setup lang="ts">
import QuietSelect from "@components/form/QuietSelect.vue";
import SettingLine from "@components/form/SettingLine.vue";
import Menu from "@components/menu/Menu.vue";
import type { ViewOption } from "@shared/useViewOption";

/**
 * How a panel looks, behind three dots: each setting one line with its choices at the end. It stays open while you change
 * them, and each works at once.
 */

// ----------[ Setup ]----------

defineProps<{
    options: ViewOption[];
    label: string;
}>();
</script>

<template>
    <Menu :label="label" :width="288" data-view-menu>
        <template v-for="option in options" :key="option.label">
            <SettingLine :label="option.label">
                <QuietSelect
                    :model-value="option.chosen"
                    :label="option.label"
                    :options="option.choices"
                    @update:model-value="option.choose"
                />
            </SettingLine>
        </template>
    </Menu>
</template>
