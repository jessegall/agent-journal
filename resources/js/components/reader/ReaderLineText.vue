<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import LinkedText from "@components/text/LinkedText.vue";
import { useShownPaths } from "@shared/shownPath";

/**
 * What a line of a reader's section says: a link to the record the line stands for, or a text in which the records it
 * names are links.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    href?: string;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <template v-if="href">
        <Link :href="href" class="text-text after:absolute after:inset-0">{{ shown(text) }}</Link>
    </template>
    <template v-else>
        <p class="whitespace-pre-wrap text-text"><LinkedText :text="shown(text)" /></p>
    </template>
</template>
