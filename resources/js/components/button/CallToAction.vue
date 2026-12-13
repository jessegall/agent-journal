<script setup lang="ts">
import { computed } from "vue";
import HeaderActions from "@components/reader/HeaderActions.vue";
import type { PageActionData } from "@/generated/types/core";

/**
 * The one action of an empty place, as a single light button without its options, led by a plus when it brings no icon.
 */
const props = defineProps<{ action: PageActionData }>();

const actions = computed(() => ({
    primary: { ...props.action, icon: props.action.icon ?? "plus", options: [], optionsLabel: null },
    secondary: [],
}));
</script>

<template>
    <HeaderActions :actions="actions" is-call-to-action />
</template>
