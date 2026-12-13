<script setup lang="ts">
/**
 * The look of an on or off switch: a 32 × 20 track whose 14 px knob keeps 3 px from every edge. It only draws; the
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
        class="relative block h-5 w-8 shrink-0 rounded-[10px] transition-colors duration-(--duration-hover)"
        :class="checked ? 'bg-brand' : 'bg-border-3'"
        data-switch-mark
    >
        <span
            class="absolute top-[3px] left-[3px] size-3.5 rounded-full transition-[translate] duration-(--duration-hover)"
            :class="checked ? 'translate-x-3 bg-on-brand' : 'bg-bg'"
        />
    </span>
</template>
