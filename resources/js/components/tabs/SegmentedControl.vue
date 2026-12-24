<script setup lang="ts" generic="TValue extends string">
import { radioGroupChoice } from "@/composables/radioGroupKeys";
import { computed, nextTick, provide, useTemplateRef } from "vue";
import SegmentedItem from "@components/tabs/SegmentedItem.vue";
import { segmentedKey } from "@components/display/segmented";

/**
 * One of a few short settings, as a radio group of SegmentedItems: an inline box with a --border-2 border, radius 7
 * and padding 2. Left and Right (and Up, Down, Home and End) move the choice and the focus, round the ends. An item's
 * icon comes through the icon slot.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    items: readonly { value: TValue; label: string; disabled?: boolean; hint?: string }[];
    bare?: boolean;
    fills?: boolean;
    disabled?: boolean;
}>();

defineSlots<{
    items?: () => unknown;
    icon?: (props: { value: TValue; isOn: boolean }) => unknown;
}>();

const selected = defineModel<TValue>({ required: true });

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");

// ----------[ Lifecycle ]----------

provide(segmentedKey, { chosen: computed(() => selected.value), choose });

// ----------[ Methods ]----------

function choose(value: string): void {
    const item = props.items.find((candidate) => candidate.value === value);
    if (!props.disabled && item && !item.disabled) {
        selected.value = item.value;
    }
}

async function moveBy(event: KeyboardEvent): Promise<void> {
    if (props.disabled) {
        return;
    }

    const next = radioGroupChoice(
        event.key,
        props.items.filter((item) => !item.disabled).map((item) => item.value),
        selected.value,
    );

    if (next === null) {
        return;
    }

    event.preventDefault();
    selected.value = next;
    await nextTick();
    root.value?.querySelector<HTMLElement>(`[data-segment="${next}"]`)?.focus();
}
</script>

<template>
    <div
        ref="root"
        role="radiogroup"
        :aria-label="label"
        :class="{
            flex: !bare && fills,
            'inline-flex': !bare && !fills,
            'gap-0.5 rounded-button border border-border-2 p-0.5': !bare,
        }"
        @keydown="moveBy"
    >
        <slot name="items">
            <template v-for="item in items" :key="item.value">
                <SegmentedItem
                    :value="item.value"
                    :disabled="disabled || item.disabled"
                    :title="item.hint"
                    :class="{ 'flex-1 pointer-coarse:min-h-10': fills }"
                >
                    <span class="inline-flex items-center gap-2">
                        <slot name="icon" :value="item.value" :is-on="selected === item.value" />
                        {{ item.label }}
                    </span>
                </SegmentedItem>
            </template>
        </slot>
    </div>
</template>
