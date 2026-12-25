<script setup lang="ts">
import { computed } from "vue";
import TextLink from "@components/text/TextLink.vue";
import { linkedPieces } from "@shared/linkedText";

/**
 * A plain text in which the records it names are links to their page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string;
}>();

// ----------[ Computed ]----------

const pieces = computed(() => linkedPieces(props.text));
</script>

<template>
    <template v-for="(piece, index) in pieces" :key="index">
        <template v-if="piece.href">
            <TextLink :href="piece.href">{{ piece.text }}</TextLink>
        </template>
        <template v-else>{{ piece.text }}</template>
    </template>
</template>
