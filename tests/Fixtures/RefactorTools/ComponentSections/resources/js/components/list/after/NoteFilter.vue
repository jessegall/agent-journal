<script setup lang="ts">
import { ref } from "vue";

// ----------[ Types ]----------

type State =
    | "open"
    | "done"
    | "all";

type Choice = { text: string }
    | { tag: string };

type Range =
    | {
          from: number;
      }
    | {
          to: number;
      }

// ----------[ Setup ]----------

const props = defineProps<{
    state: State;
    choice: Choice;
    range: Range;
}>();

// ----------[ State ]----------

const open = ref(false);
</script>

<template>
    <button type="button" @click="open = !open">{{ props.state }}</button>
</template>
