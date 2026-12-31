<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";
import type { CodeFolderData } from "@generated/types/code";

/**
 * The name of the folder the editor shows, which opens the choice between the copy of an agent and the project's own.
 */

// ----------[ Setup ]----------

defineProps<{
    shown: CodeFolderData;
    folders: CodeFolderData[];
}>();
</script>

<template>
    <Menu look="heading" align="left" :label="translate('code.frontend.files.folder')">
        <template #trigger>
            <Icon name="folder" :size="15" class="flex-none text-text-3" />
            <h1 class="m-0 truncate text-body font-medium text-text">{{ shown.label }}</h1>
            <Icon name="chevron" :size="10" class="flex-none rotate-90 text-text-3" />
        </template>
        <template v-for="folder in folders" :key="folder.address">
            <MenuItem :href="folder.address" radio :checked="folder.isShown">{{ folder.label }}</MenuItem>
        </template>
    </Menu>
</template>
