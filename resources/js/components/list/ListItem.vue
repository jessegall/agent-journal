<script setup lang="ts">
import { computed } from "vue";
import NameBlock from "@components/text/NameBlock.vue";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * One row of a list: a lead slot, a NameBlock of the title and subline, and a trail of fixed-width cells that line up
 * from row to row, in the single, two, grid or panel form, with room at its end for its menu and one button. A row that
 * opens is the pointer target while its link stays the keyboard's control; in a listbox it is an option.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        variant?: "single" | "two" | "grid" | "panel";
        selected?: boolean;
        static?: boolean;
        dim?: boolean;
        option?: boolean;
        opens?: boolean;
        bare?: boolean;
        isInset?: boolean;
        hasMenu?: boolean;
        hasButton?: boolean;
        size?: PanelListSize;
        oneLine?: boolean;
    }>(),
    {
        variant: "single",
        selected: false,
        static: false,
        dim: false,
        option: false,
        opens: false,
        isInset: false,
        hasMenu: false,
        hasButton: false,
        size: "normal",
    },
);

const PANEL_HIGHLIGHT =
    "before:absolute before:inset-x-2 before:-z-1 before:rounded-field before:transition-colors before:duration-(--duration-hover) group-focus-visible/link:before:outline-2 group-focus-visible/link:before:-outline-offset-2 group-focus-visible/link:before:outline-focus";

const PANEL_SHAPE = {
    compact: "min-h-7.5 gap-2 py-1 text-field before:inset-y-0.5 pointer-coarse:min-h-11",
    normal: "min-h-10.5 gap-2.5 py-2.5 text-field before:inset-y-1 pointer-coarse:min-h-12",
    large: "min-h-15 gap-3 py-3.25 text-empty before:inset-y-1",
};

const PANEL_LINES = { compact: 1, normal: 2, large: 3 } as const;
const PANEL_LINES_WHEN_DIM = { compact: 1, normal: 1, large: 2 } as const;

// ----------[ Computed ]----------

const shape = computed(
    () =>
        ({
            single: "flex items-center gap-2.5 py-1.5",
            two: "flex min-h-[53px] items-center gap-2.5 py-2",
            grid: "grid items-center gap-3 py-1",
            panel: `relative isolate flex items-center border-b border-line px-4 ${PANEL_SHAPE[props.size]}`,
        })[props.variant],
);

const titleLines = computed(() => {
    if (props.variant !== "panel" || props.oneLine) return 1;

    return props.dim ? PANEL_LINES_WHEN_DIM[props.size] : PANEL_LINES[props.size];
});

const padding = computed(() => {
    if (props.variant === "panel") return undefined;
    if (props.isInset) return "px-6";
    if (props.hasButton) return "pr-19.5 pl-2 pointer-coarse:pr-23";

    return props.hasMenu ? "pr-11.5 pl-2" : "px-2";
});

const highlight = computed(() => {
    if (props.variant === "panel") {
        const pointed = props.selected
            ? "before:bg-sel [--icon-ground:var(--sel)]"
            : props.opens && "group-hover/item:before:bg-hover group-hover/item:[--icon-ground:var(--hover)]";

        return [PANEL_HIGHLIGHT, pointed];
    }

    return [
        "rounded-field",
        (!props.static || props.opens) && !props.selected && "hover:bg-hover hover:[--icon-ground:var(--hover)]",
        props.selected && "bg-sel [--icon-ground:var(--sel)]",
    ];
});

// ----------[ Methods ]----------

function moveBetweenOptions(event: KeyboardEvent): void {
    if (!props.option || (event.key !== "ArrowDown" && event.key !== "ArrowUp")) {
        return;
    }

    const item = event.currentTarget as HTMLElement;
    const sibling = event.key === "ArrowDown" ? item.nextElementSibling : item.previousElementSibling;

    if (sibling instanceof HTMLElement && sibling.getAttribute("role") === "option") {
        event.preventDefault();
        sibling.focus();
    }
}
</script>

<template>
    <component
        :is="static ? 'div' : 'button'"
        :type="static ? undefined : 'button'"
        :role="option ? 'option' : undefined"
        :aria-selected="option ? selected : undefined"
        :aria-current="!option && !static && selected ? 'true' : undefined"
        :data-selected="selected ? '' : undefined"
        :class="
            bare
                ? undefined
                : [
                      'w-full text-left transition-colors duration-(--duration-hover) outline-none',
                      variant !== 'panel' && 'text-field',
                      shape,
                      padding,
                      static && !opens && 'cursor-default',
                      static && opens && 'cursor-pointer',
                      !static && 'focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-inset',
                      highlight,
                  ]
        "
        @keydown="moveBetweenOptions"
    >
        <template v-if="bare">
            <slot />
        </template>
        <template v-else>
            <slot name="lead" />
            <NameBlock :dim="dim" :lines="titleLines" :size="size">
                <template #title>
                    <slot name="title" />
                </template>
                <template v-if="$slots.subline && variant !== 'single'" #subline>
                    <slot name="subline" />
                </template>
                <template v-if="$slots.extra" #extra><slot name="extra" /></template>
            </NameBlock>
            <slot name="trail" />
        </template>
    </component>
</template>
