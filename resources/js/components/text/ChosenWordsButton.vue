<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * One of the buttons under words someone chose in a text. Pressing it leaves the choice of words as it is.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    label: string;
}>();

const emit = defineEmits<{
    choose: [];
}>();
</script>

<template>
    <GhostButton size="small" class="pointer-coarse:h-11" @mousedown.prevent @click="emit('choose')">
        <slot name="icon"><Icon :name="icon" :size="14" /></slot>
        {{ label }}
    </GhostButton>
</template>
