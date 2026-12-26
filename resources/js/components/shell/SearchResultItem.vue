<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import type { SearchResultData } from "@/generated/types/all";

/**
 * One result of the search palette: an option with its title and line, and the dots of its record's menu at its end.
 */

// ----------[ Setup ]----------

defineProps<{
    result: SearchResultData;
    id: string;
    selected: boolean;
}>();

const emit = defineEmits<{
    open: [];
    hover: [];
}>();
</script>

<template>
    <div role="presentation" class="relative">
        <ListItem
            :id="id"
            variant="two"
            option
            :selected="selected"
            :has-menu="Boolean(result.contextMenu)"
            :data-context-menu="result.contextMenu?.mark"
            @click="emit('open')"
            @mouseenter="emit('hover')"
        >
            <template #title>{{ result.title }}</template>
            <template v-if="result.line" #subline>{{ result.line }}</template>
        </ListItem>
        <template v-if="result.contextMenu">
            <div class="absolute top-1/2 right-2 z-1 flex -translate-y-1/2">
                <ItemMenuButton :mark="result.contextMenu.mark" :subject="result.title" />
            </div>
        </template>
    </div>
</template>
