<script setup lang="ts">
/**
 * One of the meanings a name can have, to choose from.
 */

// ----------[ Setup ]----------

defineProps<{
    id: string;
    name: string;
    isActive: boolean;
}>();

const emit = defineEmits<{
    choose: [];
    hover: [];
}>();
</script>

<template>
    <div
        :id="id"
        role="option"
        :aria-selected="isActive"
        class="flex-none cursor-default rounded-control px-2 py-1.5 font-mono text-small"
        :class="{ 'bg-sel': isActive }"
        @click="emit('choose')"
        @mousemove="emit('hover')"
    >
        {{ name }}
    </div>
</template>
