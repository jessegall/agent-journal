<script setup lang="ts">
import { useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SwitchLine from "@components/form/SwitchLine.vue";
import Popover from "@components/menu/Popover.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { ViewOption } from "@shared/useViewOption";

/**
 * How a list looks, behind three dots: settings with a few short choices beside each other, and what its lines show as
 * switches under a heading. It stays open while you choose, and each choice works at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    options: ViewOption[];
}>();

// ----------[ State ]----------

const settings = useTemplateRef<HTMLElement>("settings");

// ----------[ Methods ]----------

function focusChosen(): void {
    settings.value?.querySelector<HTMLElement>('[role="radio"][aria-checked="true"]')?.focus();
}

function opensGroup(index: number): boolean {
    const { heading } = props.options[index];

    return heading !== undefined && heading !== props.options[index - 1]?.heading;
}
</script>

<template>
    <Popover
        :label="translate('core.frontend.menu.view_popover.view')"
        align="right"
        :width="272"
        sheet-on-phone
        @placed="focusChosen"
    >
        <template #trigger="{ open, toggle }">
            <IconButton
                icon="dots"
                size="lg"
                round
                bold
                :icon-size="14"
                :label="translate('core.frontend.menu.view_popover.view')"
                haspopup="dialog"
                :expanded="open"
                :tooltip="false"
                data-view-popover
                @click="toggle"
            />
        </template>
        <div ref="settings" class="p-1.5">
            <template v-for="(option, index) in options" :key="option.label">
                <template v-if="option.control === 'segments'">
                    <div class="px-2 pt-1.5 pb-2.5">
                        <p class="mb-2 text-small text-text-3">{{ option.label }}</p>
                        <SegmentedControl
                            fills
                            :model-value="option.chosen"
                            :label="option.label"
                            :items="option.choices"
                            @update:model-value="option.choose"
                        />
                    </div>
                </template>
                <template v-else>
                    <template v-if="opensGroup(index)">
                        <p class="border-t border-line px-2 pt-3 pb-1 text-small text-text-3">{{ option.heading }}</p>
                    </template>
                    <SwitchLine
                        :model-value="option.chosen === option.choices[0].value"
                        :label="option.label"
                        @update:model-value="option.choose(option.choices[$event ? 0 : 1].value)"
                    />
                </template>
            </template>
        </div>
    </Popover>
</template>
