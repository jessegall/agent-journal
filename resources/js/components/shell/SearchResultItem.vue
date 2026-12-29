<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import type { SearchResultData } from "@/generated/types/all";

/**
 * One result of the search palette: an option with the icon of what it is, its title over that word and its line, and
 * the dots of its record's menu at its end.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    result: SearchResultData;
    id: string;
    selected: boolean;
}>();

const emit = defineEmits<{
    open: [];
    hover: [];
}>();

// ----------[ Computed ]----------

const subline = computed(() => [props.result.sort, props.result.line].filter(Boolean).join(" · "));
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
            <template #lead>
                <template v-if="result.icon">
                    <Icon :name="result.icon" size="md" class="flex-none text-text-3" data-search-icon />
                </template>
            </template>
            <template #title>{{ result.title }}</template>
            <template v-if="subline" #subline>{{ subline }}</template>
        </ListItem>
        <template v-if="result.contextMenu">
            <div class="absolute top-1/2 right-2 z-1 flex -translate-y-1/2">
                <ItemMenuButton :mark="result.contextMenu.mark" :subject="result.title" />
            </div>
        </template>
    </div>
</template>
