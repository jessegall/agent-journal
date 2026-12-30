<script setup lang="ts">
/**
 * The names above the columns of a list, the first column without one and the last to the right.
 */

// ----------[ Setup ]----------

defineProps<{
    names: string[];
}>();
</script>

<template>
    <div class="h-10 pt-1 text-small text-text-3 @max-[860px]:hidden!" aria-hidden="true">
        <span />
        <template v-for="(name, index) in names" :key="name">
            <span :class="{ 'text-right': index === names.length - 1 }">
                {{ name }}
            </span>
        </template>
    </div>
</template>
