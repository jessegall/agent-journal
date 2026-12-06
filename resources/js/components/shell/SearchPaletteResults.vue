<script setup lang="ts">
import { computed, ref, useId, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Icon from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import MenuSkeleton from "@components/menu/MenuSkeleton.vue";
import type { PaletteHitData, PaletteSourceData } from "@/generated/types/all";
import type { useSearchPalette } from "./useSearchPalette";

/**
 * The search palette's results: the direct open of a complete reference first, then the hits grouped by type, each row
 * the type's icon and the title with the matched words marked. More hits are appended and announced, and each end of a
 * search, such as no matches or a failed read, says what it is.
 */
const props = defineProps<{
    search: ReturnType<typeof useSearchPalette>;
    unavailable: boolean;
}>();
const emit = defineEmits<{ open: [hit: PaletteHitData]; searchAll: [] }>();

type HitGroup = { source: PaletteSourceData | null; key: string; hits: PaletteHitData[] };

const activeId = ref<string | null>(null);
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const listId = `search-results-${useId()}`;

const reply = computed(() => props.search.answer.value);
const direct = computed(() => reply.value?.directOpen ?? null);
const status = computed(() => reply.value?.status ?? null);
const announced = computed(() =>
    props.search.added.value > 0
        ? `${props.search.added.value} more results, ${props.search.hits.value.length} in all`
        : "",
);

/**
 * The hits by type of record, in the order of the types the filter menu lists; a type it does not list comes last.
 */
const groups = computed<HitGroup[]>(() => {
    const sources = props.search.sources.value;
    const byKey = new Map<string, HitGroup>();

    for (const hit of props.search.hits.value) {
        const group = byKey.get(hit.sourceKey) ?? { source: sourceOf(hit.sourceKey), key: hit.sourceKey, hits: [] };
        group.hits.push(hit);
        byKey.set(hit.sourceKey, group);
    }

    return [...byKey.values()].sort((first, second) => locationOf(sources, first.key) - locationOf(sources, second.key));
});
const isOneGroup = computed(() => props.search.within.value !== null || groups.value.length === 1);
const words = computed(() => props.search.words.value.trim());
const isEmpty = computed(() => status.value === "complete" && props.search.hits.value.length === 0 && direct.value === null);
const typeLabel = computed(() => props.search.within.value?.label.toLowerCase() ?? "");

/**
 * The sources a too broad search names as narrower, as the filter menu lists them.
 */
const narrowerSources = computed(() =>
    (reply.value?.narrowerScopes ?? []).map(sourceOf).filter((source): source is PaletteSourceData => source !== null),
);

function sourceOf(key: string): PaletteSourceData | null {
    return props.search.sources.value.find((source) => source.key === key) ?? null;
}

function locationOf(sources: PaletteSourceData[], key: string): number {
    const location = sources.findIndex((source) => source.key === key);

    return location < 0 ? sources.length : location;
}

/**
 * The excerpt cut around the words without regard to case, so the matched part is marked as text, never as markup.
 */
function piecesOf(text: string): { text: string; matched: boolean }[] {
    const words = props.search.words.value.trim();
    const at = words === "" ? -1 : text.toLowerCase().indexOf(words.toLowerCase());

    if (at < 0) {
        return [{ text, matched: false }];
    }

    return [
        { text: text.slice(0, at), matched: false },
        { text: text.slice(at, at + words.length), matched: true },
        { text: text.slice(at + words.length), matched: false },
    ].filter((piece) => piece.text !== "");
}

function press(key: string): void {
    list.value?.controlKeys(new KeyboardEvent("keydown", { key, cancelable: true }));
}

defineExpose({ press, listId, activeId });
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <p role="status" aria-live="polite" class="sr-only">{{ announced }}</p>
        <template v-if="unavailable">
            <p role="alert" class="px-3 py-2 text-small text-text-2">That item is no longer available.</p>
        </template>
        <template v-if="isEmpty">
            <div role="status" data-no-matches>
                <template v-if="search.within.value !== null">
                    <EmptyState
                        density="results"
                        icon="search"
                        :title="`No ${typeLabel} match “${words}”`"
                        text="Try other words, or look in every type."
                    >
                        <Button variant="bordered" size="small" @click="emit('searchAll')">Search all records</Button>
                    </EmptyState>
                </template>
                <template v-else>
                    <EmptyState density="results" icon="search" :title="`No matches for “${words}”`" text="Try other or fewer words." />
                </template>
            </div>
        </template>
        <div v-show="!isEmpty" :id="listId" class="min-h-0 flex-1 overflow-y-auto">
            <ListBox ref="list" v-model:active-id="activeId" label="Search results" size="palette">
                <template v-if="direct !== null">
                    <MenuItem option :id="`${listId}-direct`" @click="emit('open', direct)">{{
                        reply?.directOpenLabel
                    }}</MenuItem>
                </template>
                <template v-for="(group, location) in groups" :key="group.key">
                    <template v-if="location > 0">
                        <MenuSeparator />
                    </template>
                    <MenuGroup :label="group.source?.label ?? group.hits[0].sourceLabel" :hides-label="isOneGroup">
                        <template v-for="hit in group.hits" :key="`${hit.sourceKey}-${hit.recordId}-${hit.locationLabel}`">
                            <MenuItem
                                option
                                :id="`${listId}-${hit.sourceKey}-${hit.recordId}-${hit.locationLabel ?? ''}`"
                                :aria-label="hit.title"
                                @click="emit('open', hit)"
                            >
                                <template #leading><Icon :name="group.source?.icon ?? 'records'" :size="13" /></template>
                                <span class="truncate"
                                    ><template v-for="(piece, index) in piecesOf(hit.title)" :key="index"
                                        ><template v-if="piece.matched"
                                            ><mark class="bg-transparent font-semibold text-text">{{ piece.text }}</mark></template
                                        ><template v-else
                                            ><span>{{ piece.text }}</span></template
                                        ></template
                                    ></span
                                >
                            </MenuItem>
                        </template>
                    </MenuGroup>
                </template>
            </ListBox>
        </div>
        <div class="flex flex-wrap items-center gap-2 px-3 py-2 text-small text-text-3">
            <template v-if="search.failed.value">
                <span role="alert">The search could not be completed.</span>
                <Button variant="bordered" size="small" @click="search.searchSoon()">Retry</Button>
            </template>
            <template v-else-if="search.loading.value">
                <MenuSkeleton label="Searching" class="w-full" />
            </template>
            <template v-else-if="status === 'no_sources'">
                <span role="status">No sources are available to search.</span>
            </template>
            <template v-else-if="status === 'restart'">
                <span role="status">This search expired.</span>
                <Button variant="bordered" size="small" @click="search.searchSoon()">Search again</Button>
            </template>
            <template v-else-if="status === 'unknown_scope' || status === 'ambiguous_scope'">
                <span role="status">Choose a source:</span>
                <template v-for="source in reply?.alternatives ?? []" :key="source.key">
                    <Button variant="bordered" size="small" @click="search.searchWithin(source)">{{
                        source.display
                    }}</Button>
                </template>
            </template>
            <template v-else-if="status === 'incomplete'">
                <span role="status">{{ reply?.reason }}</span>
                <template v-for="source in narrowerSources" :key="source.key">
                    <Button variant="bordered" size="small" @click="search.searchWithin(source)">Search {{ source.label }}</Button>
                </template>
            </template>
            <template v-else-if="reply?.continuation && (status === 'more' || status === 'retryable')">
                <Button variant="bordered" size="small" @click="search.continueSearch(reply.continuation)">{{
                    status === "retryable" ? "Retry" : "Show more"
                }}</Button>
            </template>
        </div>
    </div>
</template>
