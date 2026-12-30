<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuNotice from "@components/menu/MenuNotice.vue";
import { translate } from "@shared/translate";
import type { ProjectChoiceData } from "@generated/types/chat";
import ProjectOptionItem from "./ProjectOptionItem.vue";

/**
 * The projects a chat can work on, or none of them, with only those that hold the words while there are any.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    projects: ProjectChoiceData[];
    chosen: string;
    words: string;
    emptyLabel?: string;
}>();

const emit = defineEmits<{
    choose: [project: string];
}>();

// ----------[ Computed ]----------

const wanted = computed(() => props.words.trim().toLowerCase());

const found = computed(() =>
    props.projects.filter((project) => project.option.label.toLowerCase().includes(wanted.value)),
);
</script>

<template>
    <div class="flex max-h-60 flex-col overflow-y-auto">
        <template v-if="!wanted">
            <MenuItem radio :checked="chosen === ''" @click="emit('choose', '')">
                <template #leading><Icon name="dash" :size="14" /></template>
                {{ emptyLabel ?? translate("chat.frontend.project_menu.none") }}
            </MenuItem>
        </template>
        <template v-for="{ option } in found" :key="option.value">
            <ProjectOptionItem
                :option="option"
                radio
                :checked="option.value === chosen"
                :title="option.note ?? undefined"
                @click="emit('choose', option.value)"
            />
        </template>
        <template v-if="wanted && found.length === 0">
            <MenuNotice :text="translate('chat.frontend.project_menu.none_found')" />
        </template>
    </div>
</template>
