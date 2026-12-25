<script setup lang="ts">
import type { BookTypeData } from "@generated/types/books";
import BookTypeCard from "./BookTypeCard.vue";

/**
 * What a first book can start from, each a way to the page that makes it.
 */

// ----------[ Setup ]----------

defineProps<{
    types: BookTypeData[];
}>();
</script>

<template>
    <div class="grid w-full max-w-170 grid-cols-2 gap-2.5 @min-[680px]:grid-cols-4">
        <template v-for="type in types" :key="type.type">
            <BookTypeCard :type="type" :href="type.href" />
        </template>
    </div>
</template>
