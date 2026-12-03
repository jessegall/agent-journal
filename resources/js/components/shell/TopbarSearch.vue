<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, useId, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import SearchField from "@components/form/SearchField.vue";
import { useShellOverlays } from "@/composables/useShellOverlays";
import type { PaletteHitData, PaletteSourceData, ShellData } from "@/types/generated";
import SearchPaletteResults from "./SearchPaletteResults.vue";
import { MINIMUM_CHARACTERS, useSearchPalette } from "./useSearchPalette";
import { isFocusLeaving } from "@shared/focus";

/**
 * The topbar's search box: the words are typed into the box itself, and its results open in a panel below it with the
 * scope picker. Words are searched 200 ms after the last keystroke and a late answer is dropped; Up and Down move
 * through the results, Enter opens one, and Escape or leaving the box closes the panel.
 */
const props = defineProps<{ shell: ShellData }>();
const { isSearchOpen } = useShellOverlays();
const search = useSearchPalette();
const pickingScope = ref(false);
const scopeFilter = ref("");
const activeScope = ref<string | null>(null);
const field = useTemplateRef<InstanceType<typeof SearchField>>("field");
const scopeList = useTemplateRef<InstanceType<typeof ListBox>>("scopeList");
const scopeListId = `search-scope-${useId()}`;
const panelId = `search-panel-${useId()}`;
const results = useTemplateRef<InstanceType<typeof SearchPaletteResults>>("results");
const unavailable = ref(false);

const tooShort = computed(() => search.words.value.trim().length < MINIMUM_CHARACTERS);
const scopeLabel = computed(() => (search.within.value === null ? props.shell.allSourcesLabel : search.within.value.display));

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
    field.value?.focus();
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

function move(step: 1 | -1): void {
    open();
    results.value?.press(step === 1 ? "ArrowDown" : "ArrowUp");
}

function openResult(): void {
    open();
    run();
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
        <SearchField
            ref="field"
            v-model="search.words.value"
            inset
            :label="shell.searchLabel"
            :placeholder="shell.searchLabel"
            :expanded="isSearchOpen"
            :controls="panelId"
            :active-descendant="results?.activeId ?? undefined"
            @focus="open"
            @move="move"
            @run="openResult"
            @close="close"
        />
        <Popover
            v-model:open="isSearchOpen"
            :label="shell.searchResultsLabel"
            :anchor="field?.anchor ?? null"
            align="right"
            :width="512"
            keeps-focus
        >
            <div :id="panelId" role="region" :aria-label="shell.searchResultsLabel" class="flex max-h-[70dvh] flex-col p-1.5">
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
                        :label="shell.chooseSourceLabel"
                        :placeholder="shell.sourcePlaceholder"
                        :controls="scopeListId"
                        :active-descendant="activeScope ?? undefined"
                        @move="pressScope($event === 1 ? 'ArrowDown' : 'ArrowUp')"
                        @run="pressScope('Enter')"
                        @close="pickingScope = false"
                    />
                    <div :id="scopeListId" class="max-h-48 overflow-y-auto">
                        <ListBox ref="scopeList" v-model:active-id="activeScope" :label="shell.sourcesLabel" size="palette">
                            <MenuGroup :label="shell.sourcesLabel">
                                <MenuItem option :id="`${scopeListId}-all`" @click="chooseScope(null)"
                                    >{{ shell.allSourcesLabel }}</MenuItem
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
                        {{ shell.searchHint }}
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
