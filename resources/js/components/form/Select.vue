<script setup lang="ts" generic="Value extends string | number">
import BaseButton from "@components/button/BaseButton.vue";
import { computed, ref, useId, useTemplateRef } from "vue";
import Icon from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import SearchField from "@components/form/SearchField.vue";
import { optionIdIn } from "@components/list/optionIds";

/**
 * A choice of one value: a button opening a Popover with a list that scrolls in its panel, with a search field once it
 * holds more than SEARCH_FROM options. Keys open, move and choose; Escape, Tab or a scroll outside the panel close it.
 */
const props = withDefaults(
    defineProps<{
        options: readonly { value: Value; label: string; disabled?: boolean }[];
        placeholder?: string;
        invalid?: boolean;
        searchLabel?: string;
    }>(),
    { placeholder: "Choose one", invalid: false, searchLabel: "Search" },
);

defineOptions({ inheritAttrs: false });

/**
 * The most options a list shows without a search field.
 */
const SEARCH_FROM = 8;

const value = defineModel<Value | null>({ default: null });
const isOpen = ref(false);
const popover = useTemplateRef<InstanceType<typeof Popover>>("popover");
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const search = useTemplateRef<InstanceType<typeof SearchField>>("search");
const activeId = ref<string | null>(null);
const words = ref("");
const listId = `select-${useId()}`;
const selected = computed(() => props.options.find((option) => option.value === value.value));
const isSearchable = computed(() => props.options.length > SEARCH_FROM);
const shown = computed(() => {
    const query = words.value.trim().toLowerCase();

    if (query === "") {
        return props.options;
    }

    return props.options.filter((option) => option.label.toLowerCase().includes(query));
});

function optionId(option: { value: Value }): string {
    return optionIdIn(listId, props.options, option.value);
}

function toggleFromButton(): void {
    if (isOpen.value) {
        popover.value?.dismiss();

        return;
    }

    isOpen.value = true;
}

// Once the list is placed it starts on the chosen option, and a long one takes the focus in its search field.
function startList(): void {
    activeId.value = selected.value === undefined ? null : optionId(selected.value);

    if (isSearchable.value) {
        search.value?.focus();
    }
}

// However the list closes, by a choice, a key or a click outside, it forgets its search.
function forgetSearch(): void {
    words.value = "";
}

function choose(picked: Value): void {
    value.value = picked;
    popover.value?.close();
}

// A key of the list moves or chooses in it while it is open, and opens it while it is shut.
function passOrOpen(event: KeyboardEvent): void {
    if (isOpen.value) {
        list.value?.controlKeys(event);

        return;
    }

    isOpen.value = true;
}
</script>

<template>
    <div class="relative inline-flex min-w-0 flex-col">
        <Popover
            ref="popover"
            v-model:open="isOpen"
            label="Choices"
            align="right"
            fits-trigger
            keeps-focus
            keeps-mounted
            closes-on-scroll
            closes-on-tab
            @placed="startList"
            @closed="forgetSearch"
        >
            <template #trigger="{ open, panelId }">
                <BaseButton
                    v-bind="$attrs"
                    aria-haspopup="listbox"
                    :aria-expanded="open"
                    :aria-controls="panelId"
                    :aria-activedescendant="open ? (activeId ?? undefined) : undefined"
                    :aria-invalid="invalid || undefined"
                    class="input inline-flex h-7.5 items-center justify-between gap-2 text-left"
                    @click="toggleFromButton"
                    @keydown.down.prevent="passOrOpen"
                    @keydown.up.prevent="passOrOpen"
                    @keydown.home.prevent="passOrOpen"
                    @keydown.end.prevent="passOrOpen"
                    @keydown.enter.prevent="passOrOpen"
                    @keydown.space.prevent="passOrOpen"
                >
                    <span class="truncate" :class="{ 'text-text-4': selected === undefined }">
                        {{ selected?.label ?? placeholder }}
                    </span>
                    <Icon name="caret" :size="14" class="shrink-0 text-text-3" />
                </BaseButton>
            </template>
            <div class="flex max-h-80 max-w-110 flex-col whitespace-nowrap">
                <template v-if="isSearchable">
                    <SearchField
                        ref="search"
                        v-model="words"
                        :label="searchLabel"
                        :placeholder="searchLabel"
                        :controls="listId"
                        :active-descendant="activeId ?? undefined"
                        @move="(step: 1 | -1) => list?.moveActive(step)"
                        @run="list?.chooseActive()"
                    />
                </template>
                <ListBox
                    :id="listId"
                    ref="list"
                    v-model:active-id="activeId"
                    label="Choices"
                    class="min-h-0 flex-1"
                    data-select-options
                >
                    <template v-for="option in shown" :key="option.value">
                        <MenuItem
                            option
                            :id="optionId(option)"
                            :checked="option.value === value"
                            :disabled="option.disabled"
                            @click="choose(option.value)"
                        >
                            {{ option.label }}
                        </MenuItem>
                    </template>
                </ListBox>
                <template v-if="shown.length === 0">
                    <p class="px-3 py-2 text-small text-text-3" data-select-no-match>Nothing matches</p>
                </template>
            </div>
        </Popover>
    </div>
</template>
