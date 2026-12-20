<script setup lang="ts">
import { computed } from "vue";
import NameBlock from "@components/text/NameBlock.vue";

/**
 * One row of a list: a lead slot, a NameBlock of the title and subline, and a trail of fixed-width cells that line up
 * from row to row, in the single, two or grid form. A row that opens is the pointer target while its link stays the
 * keyboard's control; in a listbox it is an option.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        variant?: "single" | "two" | "grid";
        selected?: boolean;
        static?: boolean;
        dim?: boolean;
        option?: boolean;
        opens?: boolean;
        bare?: boolean;
        isInset?: boolean;
        hasMenu?: boolean;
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
    },
);

// ----------[ Computed ]----------

const shape = computed(
    () =>
        ({
            single: "flex items-center gap-2.5 py-1.5",
            two: "flex min-h-[53px] items-center gap-2.5 py-2",
            grid: "grid items-center gap-3 py-1",
        })[props.variant],
);

const padding = computed(() => {
    if (props.isInset) return "px-6";

    return props.hasMenu ? "pr-11.5 pl-2" : "px-2";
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
                      'w-full rounded-field text-left text-field transition-colors duration-(--duration-hover) outline-none',
                      shape,
                      padding,
                      static && !opens && 'cursor-default',
                      static && opens && 'cursor-pointer',
                      !static && 'focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-inset',
                      (!static || opens) && !selected && 'hover:bg-hover hover:[--icon-ground:var(--hover)]',
                      selected && 'bg-sel [--icon-ground:var(--sel)]',
                  ]
        "
        @keydown="moveBetweenOptions"
    >
        <template v-if="bare">
            <slot />
        </template>
        <template v-else>
            <slot name="lead" />
            <NameBlock :dim="dim">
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
