<script setup lang="ts">
import StateBadge from "@components/feedback/StateBadge.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import type { ProfileImageChoiceData } from "@generated/types/profiles";

/**
 * An image in the menu of images, with where its build stands.
 */

// ----------[ Setup ]----------

defineProps<{
    option: ProfileImageChoiceData;
    isPicked: boolean;
}>();
</script>

<template>
    <MenuItem radio :checked="isPicked" :data-profile-option="option.value">
        {{ option.label }}
        <template v-if="option.state" #trailing>
            <StateBadge :label="option.state.label" :tone="option.state.tone" is-still />
        </template>
    </MenuItem>
</template>
