<script setup lang="ts">
import type { ReadReceiptSectionData } from "@shared/CoreTypes";
import { useNotifications } from "@shared/notifications";
import { watch } from "vue";

/**
 * A page's receipt part: while the page shows a target, the reader's own receipt of it, if any, becomes read, also
 * when the page moves on to another target. It draws nothing.
 */
const props = defineProps<ReadReceiptSectionData>();
const notifications = useNotifications();

watch(
    () => [props.targetKey, props.targetId] as const,
    ([targetKey, targetId]) => void notifications.markTargetRead(targetKey, targetId),
    { immediate: true },
);
</script>

<template>
    <span hidden></span>
</template>
