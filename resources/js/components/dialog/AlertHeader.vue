<script setup lang="ts">
/**
 * The mark, the title and the description of an alert.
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
    <div class="flex items-start gap-3.5 p-5">
        <span
            class="grid size-9 shrink-0 place-items-center rounded-full border border-danger-line bg-danger-soft text-danger"
        >
            <slot name="mark" />
        </span>
        <div class="flex flex-col gap-1">
            <h2 :id="titleId" class="text-base font-semibold">{{ title }}</h2>
            <template v-if="description">
                <p :id="descriptionId" class="text-field text-text-2">{{ description }}</p>
            </template>
        </div>
    </div>
</template>
