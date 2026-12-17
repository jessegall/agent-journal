<script setup lang="ts">
import { computed } from "vue";
import ListBox from "@components/list/ListBox.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * The first step of a new chat: every project to start in, or none, until one is chosen; then the chosen one alone,
 * which opens the list again when pressed, with what the page puts under it.
 */

// ----------[ Types ]----------

type ProjectRow = {
    value: string;
    label: string;
    line: string;
    icon: IconName;
    disabled?: boolean;
};

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    rows: ProjectRow[];
    chosen: string | null;
}>();

const emit = defineEmits<{
    choose: [value: string];
}>();

const isOpen = defineModel<boolean>("open", { required: true });

// ----------[ Computed ]----------

const shownRows = computed(() => (isOpen.value ? props.rows : props.rows.filter(isChosen)));

// ----------[ Methods ]----------

function isChosen(row: ProjectRow): boolean {
    return row.value === props.chosen;
}

function press(row: ProjectRow): void {
    if (!isOpen.value) {
        isOpen.value = true;

        return;
    }

    emit("choose", row.value);
}
</script>

<template>
    <div class="rounded-card border border-border-2 bg-bg" data-new-chat-projects>
        <ListBox size="bare" :label="label" class="p-1">
            <template v-for="row in shownRows" :key="row.value">
                <MenuItem
                    option
                    :checked="isOpen && isChosen(row)"
                    :disabled="row.disabled"
                    :data-new-chat-project="row.value"
                    @click="press(row)"
                >
                    <template #leading>
                        <ListItemIcon :name="row.icon" />
                    </template>
                    <span class="text-text">{{ row.label }}</span>
                    <span class="text-meta text-text-3">{{ row.line }}</span>
                    <template v-if="!isOpen" #trailing>
                        <Icon name="chevron-down" :size="12" class="text-text-3" />
                    </template>
                </MenuItem>
            </template>
        </ListBox>
        <slot />
    </div>
</template>
