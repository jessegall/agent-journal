<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import MenuItem from "@components/menu/MenuItem.vue";

/**
 * One project a new chat can start in; shown alone, its arrow says that pressing it opens the list again.
 */

// ----------[ Types ]----------

export type ProjectItem = {
    value: string;
    label: string;
    line: string;
    icon: IconName;
    disabled?: boolean;
};

// ----------[ Setup ]----------

defineProps<{
    project: ProjectItem;
    isChecked: boolean;
    isAlone: boolean;
}>();
</script>

<template>
    <MenuItem option :checked="isChecked" :disabled="project.disabled" :data-new-chat-project="project.value">
        <template #leading>
            <ListItemIcon :name="project.icon" />
        </template>
        <span class="text-text">{{ project.label }}</span>
        <span class="text-meta text-text-3">{{ project.line }}</span>
        <template v-if="isAlone" #trailing>
            <Icon name="chevron-down" :size="12" class="text-text-3" />
        </template>
    </MenuItem>
</template>
