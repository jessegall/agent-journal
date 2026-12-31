<script setup lang="ts">
import { coloredLines } from "@shared/codeColors";
import { codeGrammars } from "@shared/codeGrammars";
import { highlightCode } from "@lezer/highlight";
import { basicSetup } from "codemirror";

defineProps<{ code: string }>();
</script>

<template>
    <pre>{{ code }}</pre>
</template>
