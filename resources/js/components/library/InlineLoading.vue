<script setup lang="ts">
import Spinner from "@library/Spinner";

/**
 * One quiet line that says what is loading, with a small spinner before it.
 */
</script>

<template>
    <p role="status" class="m-0 flex items-center gap-2 text-small text-text-3"><Spinner /><slot /></p>
</template>
