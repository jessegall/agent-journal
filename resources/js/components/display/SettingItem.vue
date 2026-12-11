<script setup lang="ts">
import Chip from "@components/display/Chip.vue";
import { computed, useId } from "vue";

/**
 * One setting in a SettingGroup: a title with its hint on one side and its control from the slot on the other, or below
 * it in a block row. The slot receives titleId and hintId, so a control can name itself with them.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        changeLabel?: string;
        hint?: string;
        compact?: boolean;
        start?: boolean;
        width?: "short" | "medium" | "long";
        block?: boolean;
    }>(),
    {
        hint: undefined,
        block: false,
    },
);

const titleId = useId();
const hintId = useId();

/** A block row stacks its control below, a start row aligns to the top, any other row centres. */
const layout = computed(() => {
    if (props.block) {
        return "flex flex-col items-stretch";
    }

    return props.start ? "flex items-start" : "flex items-center";
});

/** Where the control sits: the full width of a block row, beside the title in a compact one, else at the end. */
const controlClass = computed(() => {
    if (props.block) {
        return "";
    }

    return props.compact ? "min-w-0 flex-1" : "flex shrink-0 items-center justify-end text-right";
});
</script>

<template>
    <div
        :class="[
            compact ? 'gap-3' : 'gap-4 border-b border-line px-3.5 py-3 last:border-b-0',
            layout,
            { 'justify-between': !compact && !block, 'bg-tone-warn/10': changeLabel },
        ]"
    >
        <div
            :class="
                compact
                    ? { short: 'w-12 shrink-0', medium: 'w-16 shrink-0', long: 'w-24 shrink-0' }[width ?? 'medium']
                    : 'min-w-0'
            "
        >
            <p :id="titleId" :class="compact ? 'text-small text-text-3' : 'text-body text-text'">
                {{ title }}
                <template v-if="changeLabel"
                    ><Chip>{{ changeLabel }}</Chip></template
                >
            </p>
            <template v-if="hint">
                <p :id="hintId" class="text-small text-text-3">{{ hint }}</p>
            </template>
        </div>
        <div :class="controlClass">
            <slot :title-id="titleId" :hint-id="hint ? hintId : undefined" />
        </div>
    </div>
</template>
