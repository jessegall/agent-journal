<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ShownIconName } from "@components/icon/Icon.vue";

/**
 * One row of the sidebar: an icon and a label, and what its slot puts at the end. It is a link when it has an address and
 * else a button. The narrow sidebar shows only its icon, and a phone gives it the height of a finger.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        icon?: ShownIconName | null;
        href?: string;
        isMini?: boolean;
        isCurrent?: boolean;
        isHeld?: boolean;
        depth?: number;
        hint?: string;
    }>(),
    {
        icon: null,
        href: undefined,
        isMini: false,
        isCurrent: false,
        isHeld: false,
        depth: 0,
        hint: undefined,
    },
);

const PREFETCHED_FOR = "5s";

/** The room before a row for each level it stands below another. */
const INDENTS = ["", "pl-7 max-[760px]:pl-9", "pl-12 max-[760px]:pl-15"];

// ----------[ Computed ]----------

const look = computed(() => {
    if (props.isCurrent) return "bg-sel font-medium text-text";
    if (props.isHeld) return "bg-hover text-text";

    return "text-text-3 hover:bg-hover hover:text-text-2 max-[760px]:text-text-2";
});

const prefetching = computed(() => (props.href === undefined ? {} : { prefetch: true, cacheFor: PREFETCHED_FOR }));
</script>

<template>
    <BaseButton
        v-bind="prefetching"
        :href="href"
        :title="hint ?? (isMini ? label : undefined)"
        :aria-label="isMini ? (hint ?? label) : undefined"
        :aria-current="isCurrent ? 'page' : undefined"
        class="relative flex h-7 flex-none items-center gap-[9px] rounded-button text-left text-body whitespace-nowrap transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:h-11 max-[760px]:gap-3 max-[760px]:px-3 max-[760px]:text-empty"
        :class="[look, isMini ? 'justify-center' : 'px-2', isMini ? undefined : INDENTS[depth]]"
    >
        <template v-if="icon">
            <Icon :name="icon" :size="16" />
        </template>
        <template v-if="!isMini">
            <span class="min-w-0 flex-1 truncate">{{ label }}</span>
        </template>
        <slot />
    </BaseButton>
</template>
