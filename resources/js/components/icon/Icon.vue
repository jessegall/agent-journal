<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import Spinner from "@components/feedback/Spinner.vue";
import { extensionIcons } from "@components/icon/extensionIcons";
import SiteIcon from "@components/icon/SiteIcon.vue";
import { SHAPES, STATE_SHAPES, STRIKE, type IconName as ShapeName } from "@components/icon/iconShapes";
import type { IconStatus } from "@/generated/types/core";

/**
 * One of the journal's icons or an extension's, which shows its record's state by its form; a spinner stands in its
 * place while the record is loading. A name nobody brings draws the icon of a record. A brand icon whose provider's own
 * icon the journal keeps is drawn as that one.
 */

// ----------[ Types ]----------

export type IconName = ShapeName;
/** The name of an icon an extension brings, such as ticket-board:goal. */
export type ExtensionIconName = `${string}:${string}`;
/** The icon of a record as the server names it: one of the journal's own or an extension's. */
export type ShownIconName = IconName | ExtensionIconName;
export type IconSize = "sm" | "md" | "lg" | number;

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        name: ShownIconName;
        size?: IconSize;
        bold?: boolean;
        state?: IconStatus | null;
    }>(),
    {
        size: "lg",
        bold: false,
        state: null,
    },
);

const COLOURS: Record<IconStatus, string> = {
    open: "",
    waiting: "",
    resting: "",
    failed: "",
    loading: "",
    working: "text-tone-work",
    testing: "text-tone-work",
    checking: "text-tone-work",
    done: "text-text-3",
    cancelled: "text-text-4",
    faint: "text-text-4 opacity-65",
};

const FILLS: Partial<Record<IconStatus, string>> = {
    working: "fill-current [fill-opacity:.25]",
    done: "fill-current",
};

const page = usePage<{ providerIcons?: Record<string, string> }>();

// ----------[ Computed ]----------

// Without any picture the server sends an empty list, which has names such as filter and find of its own.
const picture = computed(() => {
    const pictures = page.props?.providerIcons ?? {};

    return Object.hasOwn(pictures, props.name) ? pictures[props.name] : undefined;
});
const side = computed(() => (typeof props.size === "number" ? `${props.size}px` : `var(--icon-${props.size})`));
const own = computed<ShapeName>(() => (Object.hasOwn(SHAPES, props.name) ? (props.name as ShapeName) : "records"));
const brought = computed(() => (Object.hasOwn(SHAPES, props.name) ? undefined : extensionIcons.get(props.name)));
const stateShape = computed(() => (props.state ? STATE_SHAPES[own.value]?.[props.state] : undefined));

const shape = computed(() => {
    if (stateShape.value) return stateShape.value;

    return props.state === "cancelled" ? SHAPES[own.value] + STRIKE : SHAPES[own.value];
});

const look = computed(() => {
    if (!props.state) return undefined;

    return stateShape.value ? COLOURS[props.state] : [COLOURS[props.state], FILLS[props.state]];
});
</script>

<template>
    <template v-if="state === 'loading'">
        <Spinner />
    </template>
    <template v-else-if="picture">
        <SiteIcon :address="picture" :size="side" />
    </template>
    <template v-else-if="brought">
        <span class="relative inline-flex shrink-0" :style="{ width: side, height: side }">
            <component
                :is="brought"
                class="size-full"
                :class="look"
                :stroke-width="bold ? 2 : 1.4"
                aria-hidden="true"
                :data-icon-state="state ?? undefined"
            />
            <template v-if="state === 'cancelled'">
                <svg
                    viewBox="0 0 16 16"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.4"
                    stroke-linecap="round"
                    aria-hidden="true"
                    class="absolute inset-0 size-full text-text-4"
                    v-html="STRIKE"
                />
            </template>
        </span>
    </template>
    <template v-else>
        <svg
            :style="{ width: side, height: side }"
            viewBox="0 0 16 16"
            fill="none"
            stroke="currentColor"
            :stroke-width="bold ? 2 : 1.4"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
            class="shrink-0"
            :class="look"
            :data-icon-state="state ?? undefined"
            :data-filled-mark="own === 'github' || undefined"
            v-html="shape"
        />
    </template>
</template>
