<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";

/**
 * The floating button that opens a comment on the selected lines, its right edge at the selection's end (top and left
 * from its container), so it stays inside a full-width line. It emits dismiss when anything scrolls, and follows the
 * selection in the tab order; focus() puts the focus on it.
 */
defineProps<{ top: number; left: number }>();

const emit = defineEmits<{ comment: []; dismiss: [] }>();

const root = useTemplateRef<HTMLElement>("root");
const dismiss = () => emit("dismiss");

onMounted(() => window.addEventListener("scroll", dismiss, true));
onBeforeUnmount(() => window.removeEventListener("scroll", dismiss, true));

defineExpose({ focus: () => root.value?.querySelector("button")?.focus() });
</script>

<template>
    <div ref="root" class="absolute z-10 -translate-x-full" :style="{ top: `${top}px`, left: `${left}px` }">
        <Button variant="primary" size="sm" aria-label="Comment on the selected lines" @click="emit('comment')">
            Comment
        </Button>
    </div>
</template>
