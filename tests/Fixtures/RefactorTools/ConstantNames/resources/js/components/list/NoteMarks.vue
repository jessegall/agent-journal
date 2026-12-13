<script setup lang="ts">
import { computed } from "vue";
import NoteMark from "@components/list/NoteMark.vue";

// ----------[ Setup ]----------

const props = defineProps<{
    tone: string;
}>();

const tones = { good: "green", bad: "red" };
const markId = `mark-${props.tone}`;

// ----------[ Computed ]----------

const look = computed(() => ({ tones, markId: props.tone, text: `tones of ${markId}` }));
const first = computed(() => Object.values(tones)[0] ?? look.value.tones.good);
</script>

<template>
    <NoteMark :id="markId" :tones="tones" title="tones" :class="{ markId: first === tones.good }">{{ tones.bad }}</NoteMark>
</template>
