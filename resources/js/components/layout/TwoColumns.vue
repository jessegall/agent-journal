<script setup lang="ts">
/**
 * The main part of a page and a narrower one beside it, one under the other where there is no room; a line above them
 * parts them from the head of the page.
 */

// ----------[ Setup ]----------

defineProps<{
    hasLine?: boolean;
}>();
</script>

<template>
    <div
        class="flex-1 @min-[700px]:grid @min-[700px]:grid-cols-[minmax(0,1fr)_300px] @min-[1100px]:grid-cols-[minmax(0,1fr)_360px]"
        :class="{ 'border-t border-line': hasLine }"
    >
        <div class="min-w-0 divide-y divide-line"><slot name="main" /></div>
        <div class="min-w-0 divide-y divide-line border-t border-line @min-[700px]:border-t-0 @min-[700px]:border-l">
            <slot name="side" />
        </div>
    </div>
</template>
