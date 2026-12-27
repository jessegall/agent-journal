<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * The integration an example needs.
 */

// ----------[ Setup ]----------

defineProps<{
    service: string;
    icon: IconName;
}>();
</script>

<template>
    <span class="inline-flex items-center gap-1.5 text-small text-text-3" data-example-service>
        <Icon :name="icon" :size="13" />
        {{ service }}
    </span>
</template>
