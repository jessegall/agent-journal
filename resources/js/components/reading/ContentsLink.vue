<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import ContentsMark from "@components/reading/ContentsMark.vue";
import type { ReadingMark } from "@/generated/types/core";

/**
 * One line of the contents: a page that opens, or a chapter that folds, with how much it holds.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    href?: string | null;
    icon?: IconName;
    count?: number | null;
    mark?: ReadingMark | null;
    fold?: "open" | "closed";
    isCurrent?: boolean;
    isStrong?: boolean;
    isQuiet?: boolean;
    isName?: boolean;
    isGone?: boolean;
}>();

// ----------[ Computed ]----------

const color = computed(() => {
    if (props.isStrong) return "text-text";

    return props.isQuiet || props.mark === "planned" ? "text-text-3" : "text-text-2";
});
</script>

<template>
    <component
        :is="href ? Link : BaseButton"
        :href="href ?? undefined"
        :preserve-state="href ? true : undefined"
        :aria-current="isCurrent ? 'page' : undefined"
        :aria-expanded="fold === undefined ? undefined : fold === 'open'"
        class="relative flex min-h-8 w-full items-center gap-2.5 rounded-control px-2 py-1.5 text-left leading-5 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-[current=page]:bg-sel aria-[current=page]:font-medium aria-[current=page]:text-text max-[760px]:min-h-11 max-[760px]:text-[15px]"
        :class="[color, isName ? 'font-mono text-small' : 'text-body', { 'font-medium': isStrong && icon }]"
        data-contents-link
    >
        <template v-if="icon">
            <Icon :name="icon" :size="15" />
        </template>
        <span class="min-w-0 flex-1 [overflow-wrap:anywhere]" :class="{ 'line-through opacity-70': isGone }">
            {{ label }}
        </span>
        <template v-if="mark && mark !== 'planned' && !isGone"><ContentsMark :mark="mark" /></template>
        <template v-if="typeof count === 'number'">
            <span class="flex-none text-small text-text-3 tabular-nums">{{ count }}</span>
        </template>
        <template v-if="fold">
            <Icon
                name="chevron"
                :size="12"
                class="flex-none text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': fold === 'open' }"
            />
        </template>
    </component>
</template>
