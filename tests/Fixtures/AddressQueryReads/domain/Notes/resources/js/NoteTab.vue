<script setup lang="ts">
// Writes the open tab into the address query, the way a page must not.
const query = new URLSearchParams(window.location.search);
query.set("tab", "history");
</script>

<template>
    <div />
</template>
