<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";

/**
 * What can be done with a toolkit on an image: open its own page, move it or take it out.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
    href: string | null;
    isFirst: boolean;
    isLast: boolean;
}>();

const emit = defineEmits<{
    up: [];
    down: [];
    remove: [];
}>();
</script>

<template>
    <Menu
        :label="translate('toolkits.frontend.image.more', { name })"
        align="right"
        trigger-class="grid size-5 place-items-center pointer-coarse:size-10 rounded-control text-text-3 hover:bg-hover hover:text-text"
    >
        <template #trigger><Icon name="dots-vertical" :size="16" /></template>
        <template v-if="href">
            <MenuItem :href="href">{{ translate("toolkits.frontend.image.open") }}</MenuItem>
        </template>
        <MenuItem :disabled="isFirst" @click="emit('up')">{{ translate("toolkits.frontend.image.up") }}</MenuItem>
        <MenuItem :disabled="isLast" @click="emit('down')">{{ translate("toolkits.frontend.image.down") }}</MenuItem>
        <MenuItem @click="emit('remove')">{{ translate("toolkits.frontend.image.remove") }}</MenuItem>
    </Menu>
</template>
