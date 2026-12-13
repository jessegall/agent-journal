<script setup lang="ts">
import { useMenuTarget } from "@shared/useContextMenu";

const target = useMenuTarget(() => ({ key: "notes.entry", subject: "n1" }));
</script>

<template>
    <p :data-context-menu="target.mark">Bound</p>
    <p data-context-menu="notes.entyr/n1">Misspelt</p>
</template>
