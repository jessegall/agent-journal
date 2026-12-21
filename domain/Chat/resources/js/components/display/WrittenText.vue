<script setup lang="ts">
import { useInsertedTexts } from "../../composables/useInsertedTexts";
import InsertedName from "./InsertedName.vue";

/**
 * A text as its writer typed it, with a lock and a name for each secret in it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
}>();

// ----------[ Composables ]----------

const { parts } = useInsertedTexts(() => props.text);
</script>

<!-- prettier-ignore -->
<template>
    <span><template v-for="(part, index) in parts" :key="index"><template v-if="part.isInserted"><InsertedName :name="part.text" /></template><template v-else>{{ part.text }}</template></template></span>
</template>
