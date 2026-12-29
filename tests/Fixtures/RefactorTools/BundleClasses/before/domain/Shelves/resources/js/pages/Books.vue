<script setup lang="ts">
import type { Book, Shelf } from "@generated/types/libraryshelves";

defineProps<{ book: Book; shelf: Shelf }>();
</script>

<template>
    <h1>{{ book.title }}</h1>
</template>
