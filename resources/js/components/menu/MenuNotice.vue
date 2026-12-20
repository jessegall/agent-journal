<script setup lang="ts">
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";

/**
 * What a menu says when it has no items to show: it could not be read, or there is nothing to do.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    retryLabel?: string;
}>();

const emit = defineEmits<{
    retry: [];
}>();
</script>

<template>
    <p class="px-2 py-1.5 text-field text-text-3" role="status" data-menu-notice>{{ text }}</p>
    <template v-if="retryLabel">
        <MenuSeparator />
        <MenuItem data-menu-retry @click.stop="emit('retry')">{{ retryLabel }}</MenuItem>
    </template>
</template>
