<script setup lang="ts">
import { computed, ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SearchField from "@components/form/SearchField.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import ToolkitHeldPick from "./ToolkitHeldPick.vue";
import ToolkitPick from "./ToolkitPick.vue";
import type { ToolkitPickData } from "@generated/types/toolkits";

/**
 * What goes in a toolkit: what is in it now, each with Take out, and New tool; under it everything else that can go in,
 * with a search, each added with one press.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    picks: readonly ToolkitPickData[];
    madePins: readonly string[];
}>();

const emit = defineEmits<{
    newTool: [];
}>();

const chosen = defineModel<string[]>({ required: true });

// ----------[ State ]----------

const words = ref("");

// ----------[ Computed ]----------

const heldPicks = computed(() =>
    chosen.value.map(pickOf).filter((pick): pick is ToolkitPickData => pick !== undefined),
);

const freePicks = computed(() => props.picks.filter((pick) => !chosen.value.includes(pick.pin) && matches(pick)));

// ----------[ Methods ]----------

function pickOf(pin: string): ToolkitPickData | undefined {
    return props.picks.find((pick) => pick.pin === pin);
}

function matches(pick: ToolkitPickData): boolean {
    return [pick.name, pick.source, ...pick.commands]
        .join(" ")
        .toLowerCase()
        .includes(words.value.trim().toLowerCase());
}

function add(pin: string): void {
    chosen.value = [...chosen.value, pin];
}

function remove(pin: string): void {
    chosen.value = chosen.value.filter((held) => held !== pin);
}
</script>

<template>
    <div class="flex items-center gap-2 px-4 pt-3 pb-1.5">
        <h3 class="flex-1 font-semibold text-text">
            {{ translate("toolkits.frontend.editor.held") }}
            <span class="text-small font-normal text-text-3">{{ heldPicks.length }}</span>
        </h3>
        <SecondaryButton size="small" data-new-tool @click="emit('newTool')">
            <Icon name="plus" :size="13" />
            {{ translate("toolkits.frontend.editor.new_tool") }}
        </SecondaryButton>
    </div>
    <div class="flex flex-col gap-1.5 px-4 pb-3" data-pick-held>
        <template v-if="heldPicks.length === 0">
            <p class="rounded-field border border-dashed border-border-3 p-3.5 text-center text-field text-text-3">
                {{ translate("toolkits.frontend.editor.empty") }}
            </p>
        </template>
        <template v-for="pick in heldPicks" :key="pick.pin">
            <ToolkitHeldPick :pick="pick" :is-made="madePins.includes(pick.pin)" @remove="remove(pick.pin)" />
        </template>
    </div>
    <div class="border-t border-line px-4 pt-1.5 pb-2">
        <h3 class="py-2 font-semibold text-text">{{ translate("toolkits.frontend.editor.others") }}</h3>
        <SearchField
            v-model="words"
            inset
            :label="translate('toolkits.frontend.editor.search_tools')"
            data-pick-search
        />
    </div>
    <div class="max-h-72 overflow-y-auto pb-2" data-pick-list>
        <template v-for="pick in freePicks" :key="pick.pin">
            <ToolkitPick :pick="pick" @add="add(pick.pin)" />
        </template>
        <template v-if="freePicks.length === 0 && words">
            <div class="flex flex-col items-center gap-2.5 px-4 py-4.5 text-field text-text-3" data-pick-none>
                <p>{{ translate("toolkits.frontend.editor.no_tool", { words }) }}</p>
                <SecondaryButton size="small" @click="emit('newTool')">
                    {{ translate("toolkits.frontend.editor.new_tool") }}
                </SecondaryButton>
            </div>
        </template>
    </div>
</template>
