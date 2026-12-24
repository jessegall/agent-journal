<script setup lang="ts">
/**
 * One line of values of an automation, which wraps when it is full. A branch belongs to the line above it.
 */

// ----------[ Setup ]----------

defineProps<{
    isBranch?: boolean;
}>();
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-2 mx-3.5 my-3"
        :class="{
            'relative mt-0! ml-9.5! before:absolute before:-top-2 before:-left-3.5 before:h-5.5 before:w-2 before:rounded-bl-[5px] before:border-b before:border-l before:border-border-3':
                isBranch,
        }"
    >
        <slot />
    </div>
</template>
