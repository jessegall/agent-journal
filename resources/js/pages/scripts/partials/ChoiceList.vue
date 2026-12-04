<script setup lang="ts" generic="Value extends string | number">
import { computed, onBeforeUnmount, ref, useId, useTemplateRef, watch } from "vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import SearchField from "@components/form/SearchField.vue";
import { optionIdIn } from "@components/list/optionIds";

export type ChoiceOption<Value> = { value: Value; label: string; detail?: string; disabled?: boolean };
export type ChoiceSection<Value> = { label?: string; options: readonly ChoiceOption<Value>[] };

/**
 * A list to choose one option from, each ending in a switch that is on for the chosen one, in titled sections with an
 * optional detail line, scrolling within its height. A search label adds a search field, narrowing here or on the page.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        sections: readonly ChoiceSection<Value>[];
        emptyText: string;
        searchLabel?: string;
        searchesItself?: boolean;
    }>(),
    { searchLabel: undefined, searchesItself: true },
);

const value = defineModel<Value | null>({ default: null });
const emit = defineEmits<{ search: [words: string] }>();

/**
 * How long after the last key the words are sent to the page, in milliseconds.
 */
const SEARCH_PAUSE_MS = 300;

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const listId = `choices-${useId()}`;
const words = ref("");
const activeId = ref<string | null>(null);
let searchTimer: number | undefined;

const allOptions = computed(() => props.sections.flatMap((section) => section.options));
const shownSections = computed(() => {
    const query = words.value.trim().toLowerCase();

    if (!props.searchesItself || query === "") {
        return props.sections.filter((section) => section.options.length > 0);
    }

    return props.sections
        .map((section) => ({ ...section, options: section.options.filter((option) => matches(option, query)) }))
        .filter((section) => section.options.length > 0);
});

function matches(option: ChoiceOption<Value>, query: string): boolean {
    const text = `${option.label} ${option.detail ?? ""}`.toLowerCase();

    return text.includes(query);
}

function optionId(option: ChoiceOption<Value>): string {
    return optionIdIn(listId, allOptions.value, option.value);
}

watch(words, (typed) => {
    if (props.searchesItself) {
        return;
    }

    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => emit("search", typed), SEARCH_PAUSE_MS);
});

onBeforeUnmount(() => window.clearTimeout(searchTimer));
</script>

<template>
    <div class="flex min-h-0 flex-col overflow-hidden rounded-menu border border-border-2 bg-raised" data-choice-list>
        <template v-if="searchLabel">
            <SearchField
                v-model="words"
                :label="searchLabel"
                :placeholder="searchLabel"
                :controls="listId"
                :active-descendant="activeId ?? undefined"
                @move="(step: 1 | -1) => list?.moveActive(step)"
                @run="list?.chooseActive()"
            />
        </template>
        <div class="max-h-80 min-h-0 flex-1 overflow-y-auto p-1.5">
            <ListBox :id="listId" ref="list" v-model:active-id="activeId" :label="label" size="bare">
                <template v-for="(section, place) in shownSections" :key="section.label ?? place">
                    <template v-if="section.label">
                        <GroupLabel place="menu">{{ section.label }}</GroupLabel>
                    </template>
                    <template v-for="option in section.options" :key="option.value">
                        <MenuItem
                            option
                            switch
                            :id="optionId(option)"
                            :checked="option.value === value"
                            :disabled="option.disabled"
                            @click="value = option.value"
                        >
                            <span class="truncate">{{ option.label }}</span>
                            <template v-if="option.detail">
                                <span class="truncate text-meta text-text-3">{{ option.detail }}</span>
                            </template>
                        </MenuItem>
                    </template>
                </template>
            </ListBox>
            <template v-if="shownSections.length === 0">
                <p class="px-2 py-1.5 text-small text-text-3" data-choice-list-empty>{{ emptyText }}</p>
            </template>
        </div>
    </div>
</template>
