<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
defineProps<{ leaf: boolean; expanded: boolean; label: string }>();
const emit = defineEmits<{ toggle: [] }>();
</script>
<template>
    <template v-if="leaf">
        <span aria-hidden="true" class="w-4 shrink-0" />
    </template>
    <template v-else>
        <Button variant="bare" class="w-4 shrink-0 text-text-3 focus-visible:outline-focus" :aria-label="label" :aria-expanded="expanded" @click="emit('toggle')">
            <Icon name="caret" :size="12" :class="{ 'rotate-180': expanded }" />
        </Button>
    </template>
</template>
