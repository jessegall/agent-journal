<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * A secret in a message: a small lock and its name, in the place of its token.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();

const ICON_SIZE = 12;
</script>

<!-- prettier-ignore -->
<template>
    <span class="font-medium whitespace-nowrap" data-chat-inserted><Icon name="lock" :size="ICON_SIZE" class="mr-[3px] inline-block align-[-1px]" />{{ name }}</span>
</template>
