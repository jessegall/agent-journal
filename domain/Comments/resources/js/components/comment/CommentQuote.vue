<script setup lang="ts">
/**
 * The words of a text a comment is about; a press goes to them.
 */

// ----------[ Setup ]----------

defineProps<{
    words: string;
}>();

const emit = defineEmits<{
    show: [];
}>();
</script>

<template>
    <span
        role="button"
        tabindex="0"
        class="my-0.5 line-clamp-2 cursor-pointer border-l-2 border-border-3 pl-2 text-field text-text-2 hover:text-text"
        @click="emit('show')"
        @keydown.enter="emit('show')"
    >
        {{ words }}
    </span>
</template>
