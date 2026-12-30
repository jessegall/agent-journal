<script setup lang="ts">
import { coloredLines } from "@shared/codeColors";
import { codeGrammars } from "@shared/codeGrammars";
import { highlightCode } from "@lezer/highlight";

defineProps<{ code: string }>();
</script>

<template>
    <pre>{{ code }}</pre>
</template>
