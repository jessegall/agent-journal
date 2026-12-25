<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";

/**
 * One of the choices above a code example, such as a language; the one that shows stands out.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    isChosen: boolean;
}>();

const emit = defineEmits<{
    choose: [];
}>();
</script>

<template>
    <BaseButton
        role="tab"
        :aria-selected="isChosen"
        class="h-full flex-none text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-selected:font-medium aria-selected:text-text max-[760px]:text-body"
        @click="emit('choose')"
    >
        {{ label }}
    </BaseButton>
</template>
