<script setup lang="ts">
/**
 * A piece of code as it is written, which the page around it colours by its language.
 */

// ----------[ Setup ]----------

defineProps<{
    code: string;
    language?: string | null;
}>();
</script>

<template>
    <pre class="overflow-x-auto border-0 bg-transparent font-mono text-inherit"><code
        :class="language ? `language-${language}` : undefined"
        v-text="code"
    /></pre>
</template>
