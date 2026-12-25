<script setup lang="ts">
import DriverIcon from "@components/icon/DriverIcon.vue";
import Icon from "@components/icon/Icon.vue";
import type { ReaderPillData } from "@/generated/types/core";

/**
 * What stands on the button of a pill: its name, then the mark, the value and the quiet detail. On a line the name stands
 * at its start already, so only the value is left.
 */

// ----------[ Setup ]----------

defineProps<{
    pill: ReaderPillData;
    isLine?: boolean;
}>();
</script>

<template>
    <template v-if="pill.value && !isLine">
        <span class="flex-none text-text-3">{{ pill.title }}</span>
    </template>
    <template v-if="pill.mark"><DriverIcon class="flex-none" :mark="pill.mark" :size="14" /></template>
    <template v-else-if="pill.icon">
        <Icon class="flex-none text-text-3" :name="pill.icon" :size="13" />
    </template>
    <span class="min-w-0 truncate">{{ pill.value ?? pill.emptyLabel ?? pill.title }}</span>
    <template v-if="pill.detail && !isLine">
        <span class="max-w-1/2 flex-none truncate text-text-3">{{ pill.detail }}</span>
    </template>
    <Icon class="flex-none text-text-3" name="caret" :size="12" />
</template>
