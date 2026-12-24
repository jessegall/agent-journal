<script setup lang="ts">
/**
 * One fact of an automation: its name at the start of the line and its value after it, with the fields that change it below
 * them while they are open.
 */

// ----------[ Setup ]----------

defineProps<{
    term: string;
}>();
</script>

<template>
    <div
        class="flex min-h-7 flex-wrap items-center text-body pointer-coarse:min-h-11 pointer-coarse:text-empty"
        data-automation-fact
    >
        <dt class="w-34 flex-none text-text-3 @max-2xl:w-28">{{ term }}</dt>
        <dd class="m-0 min-w-0 flex-1 wrap-anywhere text-text"><slot /></dd>
        <template v-if="$slots.fields">
            <dd class="m-0 w-full"><slot name="fields" /></dd>
        </template>
    </div>
</template>
