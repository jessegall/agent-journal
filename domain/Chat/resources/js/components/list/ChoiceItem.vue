<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";

/**
 * One choice in a list of the new chat page: its name with a quiet line after it, and what stands before and after them.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    line: string;
}>();
</script>

<template>
    <MenuItem option>
        <template #leading>
            <slot name="leading" />
        </template>
        <span class="text-text">{{ label }}</span>
        <span class="text-meta text-text-3">{{ line }}</span>
        <template v-if="$slots.trailing" #trailing>
            <slot name="trailing" />
        </template>
    </MenuItem>
</template>
