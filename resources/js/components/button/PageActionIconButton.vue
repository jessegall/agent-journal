<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import type { IconName } from "@components/icon/Icon.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as an icon alone, named by the action's label; it runs through the page's one host.
 */

// ----------[ Setup ]----------

defineProps<{
    action: PageActionData;
    icon: IconName;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <IconButton :icon="icon" :label="action.label" @click="choose(action)" />
</template>
