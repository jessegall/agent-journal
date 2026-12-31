<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";

/**
 * Where the search window looks: the whole project, or the folder of the open file.
 */

// ----------[ Setup ]----------

const isInFolder = defineModel<boolean>({ required: true });

const PROJECT = translate("code.frontend.search.project_files");
const FOLDER = translate("code.frontend.search.current_folder");

// ----------[ Computed ]----------

const chosen = computed(() => (isInFolder.value ? FOLDER : PROJECT));
</script>

<template>
    <Menu :label="translate('code.frontend.search.scope')">
        <template #trigger>
            <span class="flex items-center gap-1 text-small whitespace-nowrap text-text-2">
                {{ chosen }}
                <Icon name="chevron" :size="10" class="rotate-90 text-text-3" />
            </span>
        </template>
        <MenuItem radio :checked="!isInFolder" @click="isInFolder = false">{{ PROJECT }}</MenuItem>
        <MenuItem radio :checked="isInFolder" @click="isInFolder = true">{{ FOLDER }}</MenuItem>
    </Menu>
</template>
