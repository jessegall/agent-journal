<script setup lang="ts">
import { computed, ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SearchField from "@components/form/SearchField.vue";
import CardGrid from "@components/list/CardGrid.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import ToolkitCard from "../components/image/ToolkitCard.vue";
import { emptyListLine } from "./emptyListLine";
import { toolkitDrag } from "./toolkitDrag";
import { useImageStack } from "./useImageStack";
import type { AddableToolkitsData, ToolkitEntryListItemData } from "@generated/types/toolkits";

/**
 * The toolkits to put on the open image, beside it, as cards: a search that also finds a command, a switch between all
 * of them and those not added yet, and New toolkit. A card is dragged onto the image or added with Add; a toolkit
 * dragged off the image onto this half is taken out.
 */

// ----------[ Types ]----------

type Shown = "all" | "free";

// ----------[ Setup ]----------

const props = defineProps<{
    addable: AddableToolkitsData;
}>();

const SHOWN_CHOICES: { value: Shown; label: string }[] = [
    { value: "all", label: translate("toolkits.frontend.image.all") },
    { value: "free", label: translate("toolkits.frontend.image.not_added") },
];

// ----------[ State ]----------

const words = ref("");
const shown = ref<Shown>("all");

// ----------[ Composables ]----------

const stack = useImageStack();

// ----------[ Computed ]----------

const items = computed(() => [...props.addable.items].sort(baseLast).filter(isShown));
const isTakingOut = computed(() => toolkitDrag.drag.value?.item.isFromImage === true);
const isOver = computed(() => toolkitDrag.drag.value?.over?.zone === "chooser");

// ----------[ Methods ]----------

function baseLast(first: ToolkitEntryListItemData, second: ToolkitEntryListItemData): number {
    return Number(first.block === undefined) - Number(second.block === undefined);
}

function isShown(item: ToolkitEntryListItemData): boolean {
    return matches(item) && (shown.value === "all" || isFree(item));
}

function matches(item: ToolkitEntryListItemData): boolean {
    return [item.label, ...item.commands].join(" ").toLowerCase().includes(words.value.trim().toLowerCase());
}

function isFree(item: ToolkitEntryListItemData): boolean {
    return item.block !== undefined && !stack.has(item.block.key);
}
</script>

<template>
    <section class="relative flex min-h-0 flex-1 flex-col bg-bg-2" data-toolkit-chooser>
        <div class="flex flex-none items-center gap-2 px-6 pt-4.5 pb-3">
            <h2 class="text-body font-semibold text-text">{{ addable.title }}</h2>
            <span class="text-small text-text-3">{{ addable.items.length }}</span>
            <span class="flex-1" />
            <PageActionButton :action="addable.newToolkit" />
        </div>
        <div class="flex flex-none flex-wrap items-center gap-2 border-b border-line px-6 pb-3.5">
            <SearchField
                v-model="words"
                inset
                :label="translate('toolkits.frontend.image.search')"
                class="min-w-0 flex-[1_1_200px]"
            />
            <SegmentedControl
                v-model="shown"
                :label="translate('toolkits.frontend.image.show')"
                :items="SHOWN_CHOICES"
            />
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto px-6 pt-4 pb-6" data-toolkit-addable>
            <CardGrid>
                <template v-for="item in items" :key="item.key">
                    <ToolkitCard :item="item" />
                </template>
            </CardGrid>
            <template v-if="items.length === 0">
                <div class="flex flex-col items-center gap-2.5 px-4 py-8 text-center text-field text-text-3">
                    <p>{{ emptyListLine(words) }}</p>
                    <PageActionButton :action="addable.newToolkit" />
                </div>
            </template>
        </div>
        <template v-if="isTakingOut">
            <div
                class="pointer-events-none absolute inset-0 z-10 grid place-items-center"
                :class="isOver ? 'bg-bg-2' : 'bg-bg'"
                data-take-out-area
            >
                <span
                    class="inline-flex items-center gap-2 rounded-card border-[1.5px] border-dashed bg-bg px-5 py-3.5 text-body"
                    :class="isOver ? 'border-danger text-danger' : 'border-border-3 text-text-2'"
                >
                    {{ translate("toolkits.frontend.image.drop_out") }}
                </span>
            </div>
        </template>
    </section>
</template>
