<script setup lang="ts">
/**
 * The form of one step that adds a service: its fields one below the other, with a line above them that says what
 * happens.
 */

// ----------[ Setup ]----------

defineProps<{
    line?: string;
}>();

const emit = defineEmits<{
    submit: [];
}>();
</script>

<template>
    <form class="flex flex-col gap-4" @submit.prevent="emit('submit')">
        <template v-if="line">
            <p class="m-0 text-field text-text-2">{{ line }}</p>
        </template>
        <slot />
    </form>
</template>
