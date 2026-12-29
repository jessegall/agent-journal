<script setup lang="ts">
import type { Book } from "@generated/types/libraryloans";
import type { Shelf } from "@generated/types/libraryshelves";

defineProps<{ book: Book; shelf: Shelf }>();
</script>

<template>
    <h1>{{ book.title }}</h1>
</template>
