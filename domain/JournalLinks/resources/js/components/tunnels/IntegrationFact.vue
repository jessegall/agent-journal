<script setup lang="ts">
/**
 * One line of what is known of a service: what it is, and its value.
 */

// ----------[ Setup ]----------

defineProps<{
    term: string;
}>();
</script>

<template>
    <div class="flex min-h-7.5 items-center pointer-coarse:min-h-10">
        <dt class="w-34 flex-none text-text-3 max-sm:w-28">{{ term }}</dt>
        <dd class="m-0 min-w-0 wrap-anywhere text-text"><slot /></dd>
    </div>
</template>
