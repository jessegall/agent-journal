<script setup lang="ts" generic="Value extends string | number">
import { computed, nextTick, onBeforeUnmount, ref, useId, useTemplateRef, watch } from "vue";
import { positionNearAnchor } from "@/composables/fixedPosition";
import { useDropdown } from "@/composables/useDropdown";
import Icon from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import ResourceItem from "@components/list/ResourceItem.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import SearchField from "@components/form/SearchField.vue";
import { optionIdIn } from "@components/list/optionIds";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * A choice of one value: a button opening a list fixed beside it that scrolls in its panel, with a search field once
 * it holds more than SEARCH_FROM options. Keys open, move and choose; Escape or a scroll outside the panel close it.
 */
const props = withDefaults(
    defineProps<{
        options: readonly { value: Value; label: string; disabled?: boolean; item?: ListPageItemData }[];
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
const { isOpen, toggle, close, root } = useDropdown("root");
const button = useTemplateRef<HTMLButtonElement>("button");
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const panel = useTemplateRef<HTMLElement>("panel");
const search = useTemplateRef<InstanceType<typeof SearchField>>("search");
const coordinates = ref({ left: 0, top: 0, minWidth: 0 });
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

async function open(): Promise<void> {
    if (!isOpen.value) {
        toggle();
    }

    await nextTick();
    locationList();
    window.addEventListener("scroll", closeOnOutsideScroll, { capture: true });
    activeId.value = selected.value === undefined ? null : optionId(selected.value);

    if (isSearchable.value) {
        search.value?.focus();
    }
}

function shut(): void {
    close();
}

// However the list closes, by a choice, a key or a click outside, it forgets its search and its scroll watch.
watch(isOpen, (isNowOpen) => {
    if (isNowOpen) {
        return;
    }

    window.removeEventListener("scroll", closeOnOutsideScroll, { capture: true });
    words.value = "";
});

function shutToButton(): void {
    shut();
    button.value?.focus();
}

// Scrolling the list itself keeps it open; scrolling anything else would leave the fixed panel behind.
function closeOnOutsideScroll(event: Event): void {
    if (panel.value?.contains(event.target as Node)) {
        return;
    }

    shut();
}

function locationList(): void {
    const box = root.value?.getBoundingClientRect();
    const element = panel.value;

    if (box === undefined || element === null) {
        return;
    }

    const near = positionNearAnchor(box, Math.max(element.offsetWidth, box.width), element.offsetHeight, "right");
    coordinates.value = { ...near, minWidth: box.width };
}

onBeforeUnmount(() => window.removeEventListener("scroll", closeOnOutsideScroll, { capture: true }));

function choose(picked: Value): void {
    value.value = picked;
    shutToButton();
}

// A key of the list moves or chooses in it while it is open, and opens it while it is shut.
function passOrOpen(event: KeyboardEvent): void {
    if (isOpen.value) {
        list.value?.controlKeys(event);

        return;
    }

    void open();
}
</script>

<template>
    <div ref="root" class="relative inline-flex min-w-0 flex-col">
        <button
            v-bind="$attrs"
            ref="button"
            type="button"
            aria-haspopup="listbox"
            :aria-expanded="isOpen"
            :aria-controls="listId"
            :aria-activedescendant="isOpen ? (activeId ?? undefined) : undefined"
            :aria-invalid="invalid || undefined"
            class="input inline-flex h-7.5 items-center justify-between gap-2 text-left"
            @click="isOpen ? shut() : open()"
            @keydown.down.prevent="passOrOpen"
            @keydown.up.prevent="passOrOpen"
            @keydown.home.prevent="passOrOpen"
            @keydown.end.prevent="passOrOpen"
            @keydown.enter.prevent="passOrOpen"
            @keydown.space.prevent="passOrOpen"
            @keydown.esc="shut"
            @keydown.tab="shut"
        >
            <template v-if="selected?.item">
                <ResourceItem :item="selected.item" is-one-line />
            </template>
            <template v-else>
                <span class="truncate" :class="{ 'text-text-4': selected === undefined }">{{
                    selected?.label ?? placeholder
                }}</span>
            </template>
            <Icon name="caret" :size="14" class="shrink-0 text-text-3" />
        </button>
        <div
            v-show="isOpen"
            ref="panel"
            class="fixed z-(--z-menu) flex max-h-80 w-max max-w-110 flex-col overflow-hidden rounded-menu border border-border-2 bg-raised whitespace-nowrap shadow-(--shadow-pop)"
            :style="{ left: `${coordinates.left}px`, top: `${coordinates.top}px`, minWidth: `${coordinates.minWidth}px` }"
        >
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
                    @close="shutToButton"
                />
            </template>
            <div class="min-h-0 flex-1 overflow-y-auto" data-select-options>
                <ListBox :id="listId" ref="list" v-model:active-id="activeId" label="Choices">
                    <template v-for="option in shown" :key="option.value">
                        <MenuItem
                            option
                            :id="optionId(option)"
                            :checked="option.value === value"
                            :disabled="option.disabled"
                            @click="choose(option.value)"
                        >
                            <template v-if="option.item">
                                <ResourceItem :item="option.item" />
                            </template>
                            <template v-else>{{ option.label }}</template>
                        </MenuItem>
                    </template>
                </ListBox>
                <template v-if="shown.length === 0">
                    <p class="px-3 py-2 text-small text-text-3" data-select-no-match>Nothing matches</p>
                </template>
            </div>
        </div>
    </div>
</template>
