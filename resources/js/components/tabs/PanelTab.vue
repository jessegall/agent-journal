<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Tooltip from "@components/display/Tooltip.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChildScreenTabData } from "@generated/types/core";

/**
 * One tab of a panel: an icon, and its name beside it while it is the open one.
 */

// ----------[ Setup ]----------

defineProps<{
    tab: ChildScreenTabData;
    isOpen: boolean;
}>();
</script>

<template>
    <Tooltip :text="tab.label" :disabled="isOpen">
        <template #default="{ describedBy }">
            <Link
                :href="tab.href"
                role="tab"
                prefetch
                preserve-scroll
                preserve-state
                :aria-selected="isOpen"
                :aria-label="tab.label"
                :aria-describedby="describedBy"
                :tabindex="isOpen ? 0 : -1"
                class="inline-flex h-7 min-w-7 flex-none items-center justify-center gap-1.5 rounded-full text-small transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                :class="
                    isOpen
                        ? 'bg-sel pr-[11px] pl-[9px] font-medium text-text'
                        : 'text-text-3 hover:bg-hover hover:text-text'
                "
            >
                <template v-if="tab.icon"><Icon :name="tab.icon" :size="15" /></template>
                <template v-if="isOpen">
                    <span class="whitespace-nowrap">{{ tab.label }}</span>
                </template>
            </Link>
        </template>
    </Tooltip>
</template>
