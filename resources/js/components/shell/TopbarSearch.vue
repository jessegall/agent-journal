<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, useId, useTemplateRef, watch } from "vue";
import Button from "@/components/library/Button.vue";
import Icon from "@/components/library/Icon.vue";
import Input from "@/components/library/Input.vue";
import ListBox from "@/components/library/ListBox.vue";
import MenuGroup from "@/components/library/MenuGroup.vue";
import MenuItem from "@/components/library/MenuItem.vue";
import Popover from "@/components/library/Popover.vue";
import SearchField from "@/components/library/SearchField.vue";
import { useShellOverlays } from "@/composables/useShellOverlays";
import type { PaletteHitData, PaletteSourceData } from "@/types/generated";
import SearchPaletteResults from "./SearchPaletteResults.vue";
import { MINIMUM_CHARACTERS, useSearchPalette } from "./useSearchPalette";
import { isFocusLeaving } from "@/library/focus";

/**
 * The topbar's search box: the words are typed into the box itself, and its results open in a panel below it with the
 * scope picker. Words are searched 200 ms after the last keystroke and a late answer is dropped; Up and Down move
 * through the results, Enter opens one, and Escape or leaving the box closes the panel.
 */
const { isSearchOpen } = useShellOverlays();
const search = useSearchPalette();
const pickingScope = ref(false);
const scopeFilter = ref("");
const activeScope = ref<string | null>(null);
const box = useTemplateRef<InstanceType<typeof Input>>("box");
const field = useTemplateRef<HTMLElement>("field");
const scopeList = useTemplateRef<InstanceType<typeof ListBox>>("scopeList");
const scopeListId = `search-scope-${useId()}`;
const panelId = `search-panel-${useId()}`;
const results = useTemplateRef<InstanceType<typeof SearchPaletteResults>>("results");
const unavailable = ref(false);

const tooShort = computed(() => search.words.value.trim().length < MINIMUM_CHARACTERS);
const scopeLabel = computed(() => (search.within.value === null ? "All sources" : search.within.value.display));

function open(): void {
    isSearchOpen.value = true;
}

function close(): void {
    isSearchOpen.value = false;
}

function closeWhenFocusLeaves(event: FocusEvent): void {
    if (isFocusLeaving(event)) {
        close();
    }
}

function chooseScope(source: PaletteSourceData | null): void {
    search.within.value = source;
    pickingScope.value = false;
    box.value?.focus();
    search.searchSoon();
}

function pressScope(key: string): void {
    scopeList.value?.controlKeys(new KeyboardEvent("keydown", { key, cancelable: true }));
}

/**
 * Opens a hit's page; a hit whose record is gone says so and leaves the panel on the same search.
 */
function visit(hit: PaletteHitData): void {
    if (hit.href === null) {
        return;
    }

    router.visit(hit.href, {
        onSuccess: () => close(),
        onHttpException: () => {
            unavailable.value = true;

            return false;
        },
    });
}

/**
 * Enter in the box opens the active result, or the direct open when none is active yet, so a complete reference opens
 * with one Enter.
 */
function run(): void {
    const direct = search.answer.value?.directOpen ?? null;

    if (results.value?.activeId === null && direct !== null) {
        visit(direct);

        return;
    }

    results.value?.press("Enter");
}

function press(event: KeyboardEvent): void {
    const actions: Record<string, () => void> = {
        ArrowDown: () => results.value?.press("ArrowDown"),
        ArrowUp: () => results.value?.press("ArrowUp"),
        Enter: run,
        Escape: close,
    };

    if (!(event.key in actions)) {
        return;
    }

    event.preventDefault();
    open();
    actions[event.key]();
}

watch(search.words, () => {
    unavailable.value = false;
    open();
    search.searchSoon();
});
watch(scopeFilter, (prefix) => void search.readSources(prefix.trim()));

watch(isSearchOpen, (isOpen) => {
    if (!isOpen) {
        pickingScope.value = false;
        search.cancel();

        return;
    }

    unavailable.value = false;
    scopeFilter.value = "";
    void search.readSources("");

    if (!tooShort.value) {
        search.searchSoon();
    }
});
</script>

<template>
    <div class="relative w-56" @focusout="closeWhenFocusLeaves">
        <label ref="field" class="relative flex items-center">
            <Icon name="search" :size="13" class="pointer-events-none absolute left-2.5 text-text-3" />
            <Input
                ref="box"
                v-model="search.words.value"
                size="sm"
                class="w-full pl-7"
                role="combobox"
                aria-label="Search"
                aria-autocomplete="list"
                :aria-expanded="isSearchOpen"
                :aria-controls="panelId"
                :aria-activedescendant="results?.activeId ?? undefined"
                placeholder="Search"
                autocomplete="off"
                @focus="open"
                @keydown="press"
            />
        </label>
        <Popover
            v-model:open="isSearchOpen"
            label="Search results"
            :anchor="field"
            align="right"
            :width="512"
            keeps-focus
        >
            <div :id="panelId" role="region" aria-label="Search results" class="flex max-h-[70dvh] flex-col p-1.5">
                <div class="flex justify-end">
                    <Button
                        variant="bordered"
                        size="small"
                        :aria-expanded="pickingScope"
                        :aria-controls="scopeListId"
                        @click="pickingScope = !pickingScope"
                        >{{ scopeLabel }}</Button
                    >
                </div>
                <template v-if="pickingScope">
                    <SearchField
                        v-model="scopeFilter"
                        label="Choose a source"
                        placeholder="Type a source's name"
                        :controls="scopeListId"
                        :active-descendant="activeScope ?? undefined"
                        @move="pressScope($event === 1 ? 'ArrowDown' : 'ArrowUp')"
                        @run="pressScope('Enter')"
                        @close="pickingScope = false"
                    />
                    <div :id="scopeListId" class="max-h-48 overflow-y-auto">
                        <ListBox ref="scopeList" v-model:active-id="activeScope" label="Sources" size="palette">
                            <MenuGroup label="Sources">
                                <MenuItem option :id="`${scopeListId}-all`" @click="chooseScope(null)"
                                    >All sources</MenuItem
                                >
                                <template v-for="source in search.sources.value" :key="source.key">
                                    <MenuItem
                                        option
                                        :id="`${scopeListId}-${source.key}`"
                                        @click="chooseScope(source)"
                                        >{{ source.display }}</MenuItem
                                    >
                                </template>
                            </MenuGroup>
                        </ListBox>
                    </div>
                </template>
                <template v-if="tooShort">
                    <p role="status" class="px-3 py-2 text-small text-text-3">
                        Type at least {{ MINIMUM_CHARACTERS }} characters to search.
                        <template v-for="hint in search.answer.value?.hints ?? []" :key="hint">
                            <span class="ml-1 text-text-2">{{ hint }}</span>
                        </template>
                    </p>
                </template>
                <template v-else>
                    <SearchPaletteResults ref="results" :search="search" :unavailable="unavailable" @open="visit" />
                </template>
            </div>
        </Popover>
    </div>
</template>
