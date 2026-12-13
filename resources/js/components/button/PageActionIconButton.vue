<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import type { IconName } from "@components/icon/Icon.vue";
import { useHostedActions } from "@/composables/usePageActions";
import type { PageActionData } from "@/generated/types/core";

/**
 * An action of a page as an icon alone, named by the action's label; it runs through the page's one host.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    action: PageActionData;
    icon: IconName;
    pressed?: boolean;
}>();

const emit = defineEmits<{
    chosen: [];
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function press(): void {
    choose(props.action);
    emit("chosen");
}
</script>

<template>
    <IconButton :icon="icon" size="xs" :label="action.label" :pressed="pressed" @click="press" />
</template>
