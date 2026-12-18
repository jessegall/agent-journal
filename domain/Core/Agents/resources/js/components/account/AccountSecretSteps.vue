<script setup lang="ts">
/**
 * The numbered steps to get the secret an account signs in with.
 */

// ----------[ Setup ]----------

defineProps<{
    steps: string[];
}>();
</script>

<template>
    <ol class="list-decimal space-y-1 pl-5 text-field text-text-2" data-sign-in-steps>
        <template v-for="text in steps" :key="text">
            <li>{{ text }}</li>
        </template>
    </ol>
</template>
