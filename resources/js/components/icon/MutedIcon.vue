<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { IconName, IconSize } from "@components/icon/Icon.vue";
defineProps<{ name: IconName; size?: IconSize }>();
</script>
<template>
    <Icon :name="name" :size="size" class="text-text-3" />
</template>
