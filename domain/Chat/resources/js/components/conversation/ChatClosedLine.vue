<script setup lang="ts">
/**
 * Why a chat takes no message, on a line in place of the message box, with what can be done about it under it.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <div class="mt-2 mb-6 flex flex-col items-center gap-5">
        <p
            class="m-0 flex w-full items-center gap-3 text-small text-text-3 before:h-px before:flex-1 before:bg-line after:h-px after:flex-1 after:bg-line"
        >
            {{ text }}
        </p>
        <slot />
    </div>
</template>
