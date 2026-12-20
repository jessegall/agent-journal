<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";

/**
 * A row of the list of chats that is not a chat but a way on, such as New chat: an icon, its words and what stands at
 * its end.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    href?: string;
    id?: string;
}>();
</script>

<template>
    <MenuItem :id="id" :option="id !== undefined" :href="href">
        <template #leading><Icon :name="icon" size="md" /></template>
        <slot />
        <template v-if="$slots.end" #trailing><slot name="end" /></template>
    </MenuItem>
</template>
