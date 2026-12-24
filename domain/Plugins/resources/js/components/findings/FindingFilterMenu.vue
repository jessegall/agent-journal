<script setup lang="ts">
import { computed, ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import Popover from "@components/menu/Popover.vue";
import type { FindingChoiceData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import FindingFilterChoices from "./FindingFilterChoices.vue";

/**
 * One filter of the findings: a button that names what they are narrowed to, and opens the rules or folders to choose
 * from with how many findings each has.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    choices: readonly FindingChoiceData[];
    chosen: readonly string[];
    isWide?: boolean;
}>();

const emit = defineEmits<{
    toggle: [value: string];
    clear: [];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
const popover = useTemplateRef<InstanceType<typeof Popover>>("popover");

// ----------[ Computed ]----------

const isOn = computed(() => props.chosen.length > 0);

const chosenText = computed(() =>
    props.chosen.map((value) => props.choices.find((choice) => choice.value === value)?.label ?? value).join(", "),
);
</script>

<template>
    <div class="relative flex min-w-0" :class="{ 'w-full': isWide }">
        <Popover ref="popover" v-model:open="isOpen" :label="label" :width="280" sheet-on-phone>
            <template #trigger="{ open, panelId }">
                <BaseButton
                    aria-haspopup="dialog"
                    :aria-expanded="open"
                    :aria-controls="panelId"
                    class="inline-flex h-7.5 min-w-0 items-center gap-1.5 rounded-button border px-2.5 text-field whitespace-nowrap transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus max-sm:h-11 max-sm:px-3.5"
                    :class="[
                        isOn || open ? 'border-border-3 bg-sel text-text' : 'border-border-2 text-text-2',
                        isWide ? 'w-full' : 'max-w-72',
                        { 'pr-7 max-sm:pr-11': isOn },
                    ]"
                    :data-finding-filter="label"
                    @click="popover?.toggle()"
                >
                    <span class="min-w-0 flex-1 truncate text-left">{{ isOn ? chosenText : label }}</span>
                    <template v-if="!isOn"><Icon name="caret" :size="12" class="flex-none text-text-3" /></template>
                </BaseButton>
            </template>
            <FindingFilterChoices :label="label" :choices="choices" :chosen="chosen" @toggle="emit('toggle', $event)" />
        </Popover>
        <template v-if="isOn">
            <BaseButton
                class="absolute inset-y-0 right-0 grid w-7 place-items-center text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-sm:w-11"
                :aria-label="translate('plugins.frontend.findings.clear')"
                data-finding-filter-clear
                @click="emit('clear')"
            >
                <Icon name="close" :size="11" />
            </BaseButton>
        </template>
    </div>
</template>
