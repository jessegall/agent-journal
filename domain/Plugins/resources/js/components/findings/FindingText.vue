<script setup lang="ts">
import { useColoredCode } from "../../composables/coloredCode";

/**
 * A few lines of code in the colours of their file.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    code: string;
    fileName: string;
}>();

// ----------[ Composables ]----------

const lines = useColoredCode(
    () => props.code,
    () => props.fileName,
);
</script>

<template>
    <pre
        class="m-0 overflow-x-auto font-mono text-small leading-5 text-text"
    ><code><template v-for="(pieces, index) in lines" :key="index"><span class="block min-h-5"><template v-for="(piece, position) in pieces" :key="position"><span :class="piece.classes">{{ piece.text }}</span></template></span></template></code></pre>
</template>
