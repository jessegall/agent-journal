<script setup lang="ts">
const words = ["book-shelves.frontend.first"];

const status = translate(`book-shelves.frontend.status.${props.status}`);
</script>

<template>
    <p>{{ translate(isOpen ? "book-shelves.frontend.open" : "book-shelves.frontend.closed") }}</p>
    <p>{{ translate(isFull ? "book-shelves.frontend.missing" : "book-shelves.frontend.open") }}</p>
</template>
