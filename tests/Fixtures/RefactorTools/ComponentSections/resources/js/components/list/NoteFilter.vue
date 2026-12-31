<script setup lang="ts">
import { ref } from "vue";

const open = ref(false);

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

const props = defineProps<{ state: State; choice: Choice; range: Range }>();
</script>

<template>
    <button type="button" @click="open = !open">{{ props.state }}</button>
</template>
