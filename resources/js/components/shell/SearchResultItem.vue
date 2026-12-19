<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import type { SearchResultData } from "@/generated/types/all";

/**
 * One result of the search palette: an option with its title and line, and the dots of its record's menu beside it.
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
    <div role="presentation" class="flex items-center pr-2">
        <ListItem
            :id="id"
            variant="two"
            option
            class="min-w-0 flex-1"
            :selected="selected"
            :data-context-menu="result.contextMenu?.mark"
            @click="emit('open')"
            @mouseenter="emit('hover')"
        >
            <template #title>{{ result.title }}</template>
            <template v-if="result.line" #subline>{{ result.line }}</template>
        </ListItem>
        <template v-if="result.contextMenu">
            <ItemMenuButton :mark="result.contextMenu.mark" :subject="result.title" />
        </template>
    </div>
</template>
