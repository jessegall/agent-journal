<script setup lang="ts">
/**
 * One fact of a FactList: its term with the value beside it. One that stacks has its value below the term, over the whole
 * width, where the reader is narrow.
 */

// ----------[ Setup ]----------

defineProps<{
    term: string;
    header?: boolean;
    stacks?: boolean;
}>();
</script>
<template>
    <div :class="header ? 'flex flex-col gap-0.5 px-2.5 py-1.5 md:flex-row md:gap-3' : 'contents'">
        <dt class="text-text-3" :class="{ 'md:w-40 md:flex-none': header, '@max-[480px]:col-span-2': stacks }">
            {{ term }}
        </dt>
        <dd class="m-0 min-w-0 text-text-2 [overflow-wrap:anywhere]" :class="{ '@max-[480px]:col-span-2': stacks }">
            <slot />
        </dd>
    </div>
</template>
