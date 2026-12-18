<script setup lang="ts">
import { computed } from "vue";
import ListBox from "@components/list/ListBox.vue";
import NewChatProjectItem, { type ProjectItem } from "./NewChatProjectItem.vue";

/**
 * The first step of a new chat: every project to start in, or none, until one is chosen; then the chosen one alone,
 * which opens the list again when pressed, with what the page puts under it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    rows: ProjectItem[];
    chosen: string | null;
}>();

const emit = defineEmits<{
    choose: [value: string];
}>();

const isOpen = defineModel<boolean>("open", { required: true });

// ----------[ Computed ]----------

const shownRows = computed(() => (isOpen.value ? props.rows : props.rows.filter(isChosen)));

// ----------[ Methods ]----------

function isChosen(row: ProjectItem): boolean {
    return row.value === props.chosen;
}

function press(row: ProjectItem): void {
    if (!isOpen.value) {
        isOpen.value = true;

        return;
    }

    emit("choose", row.value);
}
</script>

<template>
    <div class="flex flex-col gap-1.5" data-new-chat-row="project">
        <span class="text-small text-text-3">{{ label }}</span>
        <div class="rounded-card border border-border-2 bg-bg" data-new-chat-projects>
            <ListBox size="bare" :label="label" class="p-1">
                <template v-for="row in shownRows" :key="row.value">
                    <NewChatProjectItem
                        :project="row"
                        :is-checked="isOpen && isChosen(row)"
                        :is-alone="!isOpen"
                        @click="press(row)"
                    />
                </template>
            </ListBox>
            <slot />
        </div>
    </div>
</template>
