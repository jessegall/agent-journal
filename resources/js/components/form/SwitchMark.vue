<script setup lang="ts">
/**
 * The look of an on or off switch: a 26 × 16 track whose 12 px knob keeps 2 px from every edge. It only draws; the
 * control around it (a Toggle, a menu item) takes the clicks and says the state to assistive technology.
 */

// ----------[ Setup ]----------

defineProps<{
    checked: boolean;
}>();
</script>

<template>
    <span
        aria-hidden="true"
        class="relative block h-4 w-6.5 shrink-0 rounded-full transition-colors duration-(--duration-hover)"
        :class="checked ? 'bg-brand' : 'bg-border-3'"
        data-switch-mark
    >
        <span
            class="absolute top-0.5 left-0.5 size-3 rounded-full transition-[translate] duration-(--duration-hover)"
            :class="checked ? 'translate-x-2.5 bg-on-brand' : 'bg-bg'"
        />
    </span>
</template>
