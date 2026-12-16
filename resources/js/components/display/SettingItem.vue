<script setup lang="ts">
import { computed, useId } from "vue";
import HighlightedText from "@components/text/HighlightedText.vue";

/**
 * One setting in a SettingGroup: a title with its hint on one side and its control from the slot on the other, or below
 * it in a block row. A changed setting gets a dot in the row's left margin, named by the change label. The words
 * searched for are marked in the title and hint. The slot receives titleId and hintId, so a control can name itself
 * with them.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        title: string;
        changeLabel?: string;
        hint?: string;
        marked?: string;
        compact?: boolean;
        start?: boolean;
        width?: "short" | "medium" | "long";
        block?: boolean;
    }>(),
    {
        hint: undefined,
        marked: undefined,
        block: false,
    },
);

// ----------[ Composables ]----------

const titleId = useId();
const hintId = useId();

// ----------[ Computed ]----------

const layout = computed(() => {
    if (props.block) {
        return "flex flex-col items-stretch";
    }

    return props.start ? "flex items-start" : "flex items-center";
});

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
            compact
                ? 'gap-3'
                : 'group/setting relative gap-6 border-b border-border-inner py-4 pr-5 pl-6 last:border-b-0',
            layout,
            { 'justify-between': !compact && !block },
        ]"
    >
        <template v-if="changeLabel">
            <span class="absolute top-5.5 left-2.25 size-1.5 rounded-full bg-brand" data-setting-changed>
                <span class="sr-only">{{ changeLabel }}</span>
            </span>
        </template>
        <div
            :class="
                compact
                    ? { short: 'w-12 shrink-0', medium: 'w-16 shrink-0', long: 'w-24 shrink-0' }[width ?? 'medium']
                    : 'flex min-w-0 flex-col gap-0.75 pt-px'
            "
        >
            <p :id="titleId" :class="compact ? 'text-small text-text-3' : 'text-body font-medium text-text'">
                <HighlightedText :text="title" :words="marked" />
            </p>
            <template v-if="hint">
                <p :id="hintId" class="text-small text-text-3" :class="{ 'max-w-105': !compact }">
                    <HighlightedText :text="hint" :words="marked" />
                </p>
            </template>
        </div>
        <div :class="controlClass">
            <slot :title-id="titleId" :hint-id="hint ? hintId : undefined" />
        </div>
    </div>
</template>
