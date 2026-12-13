<script setup lang="ts">
import { computed } from "vue";
import NoteMark from "@components/list/NoteMark.vue";

// ----------[ Setup ]----------

const props = defineProps<{
    tone: string;
}>();

const TONES = { good: "green", bad: "red" };
const MARK_ID = `mark-${props.tone}`;

// ----------[ Computed ]----------

const look = computed(() => ({ tones: TONES, markId: props.tone, text: `tones of ${MARK_ID}` }));
const first = computed(() => Object.values(TONES)[0] ?? look.value.tones.good);
</script>

<template>
    <NoteMark :id="MARK_ID" :tones="TONES" title="tones" :class="{ MARK_ID: first === TONES.good }">{{ TONES.bad }}</NoteMark>
</template>
