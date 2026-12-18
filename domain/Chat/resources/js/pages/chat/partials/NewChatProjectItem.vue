<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import ChoiceItem from "../../../components/list/ChoiceItem.vue";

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
    <ChoiceItem
        :label="project.label"
        :line="project.line"
        :checked="isChecked"
        :disabled="project.disabled"
        :data-new-chat-project="project.value"
    >
        <template #leading>
            <ListItemIcon :name="project.icon" />
        </template>
        <template v-if="isAlone" #trailing>
            <Icon name="chevron-down" :size="12" class="text-text-3" />
        </template>
    </ChoiceItem>
</template>
