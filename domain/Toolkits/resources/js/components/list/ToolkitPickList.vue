<script setup lang="ts">
import { computed, ref } from "vue";
import SearchField from "@components/form/SearchField.vue";
import { translate } from "@shared/translate";
import ToolkitPick from "./ToolkitPick.vue";
import type { ToolkitPickData } from "@/generated/types/toolkits";

/**
 * Everything that can go in a toolkit, each ticked when it is in: what it held when the dialog opened stays on top, and
 * the search looks through the rest. A row never moves when it is ticked.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    picks: readonly ToolkitPickData[];
    held: readonly string[];
}>();

const chosen = defineModel<string[]>({ required: true });

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const heldPicks = computed(() => props.picks.filter((pick) => props.held.includes(pick.pin)));
const remainingPicks = computed(() => props.picks.filter((pick) => !props.held.includes(pick.pin) && matches(pick)));

// ----------[ Methods ]----------

function matches(pick: ToolkitPickData): boolean {
    return [pick.name, ...pick.commands].join(" ").toLowerCase().includes(words.value.trim().toLowerCase());
}
</script>

<template>
    <div class="border-b border-line px-4 py-2">
        <SearchField v-model="words" inset :label="translate('toolkits.frontend.editor.search')" data-pick-search />
    </div>
    <div class="h-72 overflow-y-auto" data-pick-list>
        <template v-if="heldPicks.length > 0">
            <p class="border-b border-line px-4 pt-3 pb-1.5 text-badge font-semibold text-text-3">
                {{ translate("toolkits.frontend.editor.held") }}
            </p>
            <template v-for="pick in heldPicks" :key="pick.pin">
                <ToolkitPick v-model="chosen" :pick="pick" />
            </template>
            <p class="border-b border-line px-4 pt-3 pb-1.5 text-badge font-semibold text-text-3">
                {{ translate("toolkits.frontend.editor.others") }}
            </p>
        </template>
        <template v-for="pick in remainingPicks" :key="pick.pin">
            <ToolkitPick v-model="chosen" :pick="pick" />
        </template>
        <template v-if="remainingPicks.length === 0 && words">
            <p class="px-4 py-6 text-center text-small text-text-3" data-pick-none>
                {{ translate("toolkits.frontend.editor.none", { words }) }}
            </p>
        </template>
    </div>
</template>
