<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The integration an example needs.
 */

// ----------[ Setup ]----------

defineProps<{
    service: string;
}>();
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-small text-text-3" data-example-service>
        <Icon name="connections" :size="13" />
        {{ service }}
    </span>
</template>
