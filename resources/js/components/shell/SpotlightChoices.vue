<script setup lang="ts">
import { computed, ref, useId, useTemplateRef, watch } from "vue";
import SearchField from "@components/form/SearchField.vue";
import ListBox from "@components/list/ListBox.vue";
import SpotlightChoice from "./SpotlightChoice.vue";
import type { ChoiceGroup } from "./spotlightChoices";

/**
 * The choices of one search filter, one at a time: a radio list in groups, under a field that searches it when it is
 * long. Up and Down move, Enter chooses.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        groups: readonly ChoiceGroup[];
        searchLabel?: string | null;
    }>(),
    {
        searchLabel: null,
    },
);

const emit = defineEmits<{
    choose: [key: string];
}>();

const words = defineModel<string>("words", { default: "" });

const LIST_ID = `spotlight-choices-${useId()}`;
const HAS_KEYBOARD = window.matchMedia("(pointer: fine)").matches;

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const activeId = ref<string | null>(null);

// ----------[ Computed ]----------

const keys = computed(() => props.groups.flatMap((group) => group.choices.map((choice) => choice.key)));

// ----------[ Watchers ]----------

watch(keys, () => (activeId.value = null));

// ----------[ Methods ]----------

function optionId(key: string): string {
    return `${LIST_ID}-${key}`;
}
</script>

<template>
    <div class="flex max-h-90 flex-col" data-spotlight-choices>
        <template v-if="searchLabel">
            <SearchField
                v-model="words"
                :autofocus="HAS_KEYBOARD"
                :label="searchLabel"
                :controls="LIST_ID"
                :active-descendant="activeId ?? undefined"
                @move="list?.moveActive($event)"
                @run="list?.chooseActive()"
            />
        </template>
        <ListBox
            :id="LIST_ID"
            ref="list"
            v-model:active-id="activeId"
            :label="label"
            size="bare"
            class="min-h-0 flex-1 overflow-y-auto p-1.5 outline-none"
            :tabindex="searchLabel ? undefined : 0"
            :autofocus="searchLabel ? undefined : true"
            :aria-activedescendant="searchLabel ? undefined : (activeId ?? undefined)"
            @keydown="!searchLabel && list?.controlKeys($event)"
        >
            <template v-for="(group, index) in groups" :key="index">
                <template v-if="group.title">
                    <div role="presentation" class="mx-2 mt-2 mb-1 text-small text-text-3">{{ group.title }}</div>
                </template>
                <template v-else-if="index > 0">
                    <div role="presentation" class="-mx-1.5 my-1.5 border-t border-line" />
                </template>
                <SpotlightChoice
                    v-for="choice in group.choices"
                    :id="optionId(choice.key)"
                    :key="choice.key"
                    :choice="choice"
                    :is-active="optionId(choice.key) === activeId"
                    @choose="emit('choose', choice.key)"
                    @hover="activeId = optionId(choice.key)"
                />
            </template>
        </ListBox>
    </div>
</template>
