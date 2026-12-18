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
    items: ProjectItem[];
    chosen: string | null;
}>();

const emit = defineEmits<{
    choose: [value: string];
}>();

const isOpen = defineModel<boolean>("open", { required: true });

// ----------[ Computed ]----------

const shownItems = computed(() => (isOpen.value ? props.items : props.items.filter(isChosen)));

// ----------[ Methods ]----------

function isChosen(item: ProjectItem): boolean {
    return item.value === props.chosen;
}

function press(item: ProjectItem): void {
    if (!isOpen.value) {
        isOpen.value = true;

        return;
    }

    emit("choose", item.value);
}
</script>

<template>
    <div class="flex flex-col gap-1.5" data-new-chat-item="project">
        <span class="text-small text-text-3">{{ label }}</span>
        <div class="rounded-card border border-border-2 bg-bg" data-new-chat-projects>
            <ListBox size="bare" :label="label" class="p-1">
                <template v-for="item in shownItems" :key="item.value">
                    <NewChatProjectItem
                        :project="item"
                        :is-checked="isOpen && isChosen(item)"
                        :is-alone="!isOpen"
                        @click="press(item)"
                    />
                </template>
            </ListBox>
            <slot />
        </div>
    </div>
</template>
