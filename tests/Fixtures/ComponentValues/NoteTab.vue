<script setup lang="ts">
import { computed, ref } from "vue";

// ----------[ Props ]----------

const props = defineProps<{ notes: { key: string; isOpen: boolean }[]; tone: string | null }>();

// ----------[ State ]----------

const isShown = ref(props.notes.length > 0 ? props.tone !== null : false);
const lastKey = ref(keyOfLast());

const openKey = ref(
    props.notes
        .find((note) => note.isOpen)
        ?.key ?? null,
);

// ----------[ Computed ]----------
const look = computed(() => (props.tone === null ? "plain" : props.tone === "loud" ? "strong" : "quiet"));

// ----------[ Methods ]----------

function keyOfLast(): string | null {
    return props.notes.at(-1)?.key ?? null;
}
</script>

<template>
    <p v-if="isShown" :class="look">{{ openKey }}{{ lastKey }}</p>
</template>
