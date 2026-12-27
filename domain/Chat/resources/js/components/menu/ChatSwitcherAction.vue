<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";

/**
 * A row of the list of chats that is not a chat but a way on, such as New chat: an icon, its words and at its end how many
 * chats it leads to. A strong one is as bright as the chat you are in.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    href?: string;
    id?: string;
    strong?: boolean;
    count?: number;
}>();
</script>

<template>
    <MenuItem :id="id" :option="id !== undefined" :href="href">
        <template #leading><Icon :name="icon" size="md" /></template>
        <span :class="{ 'font-medium text-text': strong }"><slot /></span>
        <template v-if="count !== undefined" #trailing>
            <span class="text-small text-text-3 tabular-nums">{{ count }}</span>
        </template>
    </MenuItem>
</template>
