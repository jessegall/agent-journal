<script setup lang="ts">
import Icon from "./Icon.vue";
defineProps<{ leaf: boolean; expanded: boolean; label: string }>();
const emit = defineEmits<{ toggle: [] }>();
</script>
<template>
    <span v-if="leaf" aria-hidden="true" class="w-4 shrink-0" />
    <button v-else type="button" class="w-4 shrink-0 text-text-3 focus-visible:outline-focus" :aria-label="label" :aria-expanded="expanded" @click="emit('toggle')">
        <Icon name="caret" :size="12" :class="{ 'rotate-180': expanded }" />
    </button>
</template>
