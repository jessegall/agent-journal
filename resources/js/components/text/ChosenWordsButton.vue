<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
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
    <SecondaryButton size="small" class="shadow-pop pointer-coarse:h-11" @mousedown.prevent @click="emit('choose')">
        <Icon :name="icon" :size="14" />
        {{ label }}
    </SecondaryButton>
</template>
