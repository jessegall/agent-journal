<script setup lang="ts">
/**
 * How a check stands in a few words beside its ring, with its numbers or its progress after it.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    line: string;
    isWarning?: boolean;
}>();

defineSlots<{
    mark?: () => unknown;
    default?: () => unknown;
}>();
</script>

<template>
    <div class="flex flex-none flex-wrap items-center gap-x-4 gap-y-4 px-4 pt-6 pb-5 sm:px-6" data-finding-state>
        <slot name="mark" />
        <div class="min-w-0">
            <h2 class="text-[22px] leading-[1.3] font-semibold" :class="isWarning ? 'text-tone-warn' : 'text-text'">
                {{ title }}
            </h2>
            <p class="m-0 text-body text-text-3 tabular-nums">{{ line }}</p>
        </div>
        <slot />
    </div>
</template>
