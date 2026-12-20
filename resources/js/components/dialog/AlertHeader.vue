<script setup lang="ts">
/**
 * The sign, the title and the line of an alert.
 */

// ----------[ Setup ]----------

defineProps<{
    titleId: string;
    title: string;
    description?: string;
    descriptionId: string;
}>();
</script>

<template>
    <div class="flex items-start gap-3 px-4 py-4.5">
        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-danger-soft text-danger">
            <slot name="mark" />
        </span>
        <div class="flex min-w-0 flex-col gap-1 pt-1.5">
            <h2 :id="titleId" class="m-0 text-empty font-semibold">{{ title }}</h2>
            <template v-if="description">
                <p :id="descriptionId" class="m-0 text-body text-text-2">{{ description }}</p>
            </template>
        </div>
    </div>
</template>
