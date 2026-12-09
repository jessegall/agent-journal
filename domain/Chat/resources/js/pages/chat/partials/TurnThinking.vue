<script setup lang="ts">
import NativeDisclosure from "@components/layout/NativeDisclosure.vue";
import type { TurnThinkingData } from "@generated/types/chat";
import { computed, ref } from "vue";

/**
 * The thinking one turn showed, folded by default: its label says whether the turn still thinks, finished or was cut
 * off. The parent keys it by turn, so the viewer's open or folded choice stays as the text grows and the turn ends.
 */
const props = defineProps<{ thinking: TurnThinkingData }>();

const open = ref(false);
const labels: Record<TurnThinkingData["status"], string> = {
    active: "Thinking…",
    completed: "Thinking",
    interrupted: "Thinking interrupted",
};
const label = computed(() => labels[props.thinking.status]);
</script>

<template>
    <template v-if="thinking.text">
        <NativeDisclosure v-model:open="open" data-turn-thinking :data-status="thinking.status">
            <template #summary>{{ label }}</template>
            <pre class="whitespace-pre-wrap font-sans text-small text-text-2">{{ thinking.text }}</pre>
            <template v-if="thinking.isTruncated">
                <span class="text-small text-text-3">Display limit reached</span>
            </template>
        </NativeDisclosure>
    </template>
</template>
