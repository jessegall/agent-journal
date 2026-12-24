<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The skill that says how a rule is kept.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();
</script>

<template>
    <p class="m-0 flex items-center gap-2 text-body text-text" data-finding-skill>
        <Icon name="book" :size="14" class="flex-none" />
        {{ name }}
    </p>
</template>
