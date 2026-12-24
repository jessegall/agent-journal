<script setup lang="ts">
/**
 * The look of an on or off switch: a track of 26 × 16, or 32 × 18 when large, whose knob keeps 2 px from every edge. It
 * only draws; the control around it (a Toggle, a menu item) takes the clicks and says the state to assistive technology.
 */

// ----------[ Setup ]----------

defineProps<{
    checked: boolean;
    isLarge?: boolean;
}>();
</script>

<template>
    <span
        aria-hidden="true"
        class="relative block shrink-0 rounded-full transition-colors duration-(--duration-hover)"
        :class="[checked ? 'bg-brand' : 'bg-border-3', isLarge ? 'h-4.5 w-8' : 'h-4 w-6.5']"
        data-switch-mark
    >
        <span
            class="absolute top-0.5 left-0.5 rounded-full transition-[translate] duration-(--duration-hover)"
            :class="[
                isLarge ? 'size-3.5' : 'size-3',
                checked ? 'bg-on-brand' : 'bg-bg',
                checked && (isLarge ? 'translate-x-3.5' : 'translate-x-2.5'),
            ]"
        />
    </span>
</template>
