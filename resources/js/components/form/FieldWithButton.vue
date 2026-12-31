<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * One field with the button that sends it, in a frame of its own: an icon, the field, and at its end the button or how
 * the send stands.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    isInvalid?: boolean;
}>();

defineSlots<{
    default?: () => unknown;
    end?: () => unknown;
}>();

const emit = defineEmits<{
    submit: [];
}>();
</script>

<template>
    <form
        class="flex h-14 items-center gap-2.5 rounded-card border bg-bg-2 pr-1.5 pl-3.5 text-text-3 @2xl/page:h-12"
        :class="isInvalid ? 'border-danger' : 'border-border-3 focus-within:border-text-3'"
        data-field-with-button
        @submit.prevent="emit('submit')"
    >
        <Icon :name="icon" :size="16" />
        <slot />
        <slot name="end" />
    </form>
</template>
