<script setup lang="ts">
/**
 * One list of folders under its name, with as many beside each other as fit. What adds to it stands in the line of the
 * name, which is high enough that nothing moves once the field opens there.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
}>();
</script>

<template>
    <div class="not-first:mt-2 max-[760px]:not-first:mt-1" :data-plugin-folder-group="title">
        <div class="relative flex min-h-9.5 items-center gap-2 max-[760px]:min-h-13">
            <h4 class="flex-none text-field text-text-2">{{ title }}</h4>
            <slot name="aside" />
        </div>
        <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(236px,100%),1fr))] gap-x-6">
            <slot />
        </ul>
        <slot name="under" />
    </div>
</template>
