<script setup lang="ts">
import Spinner from "@library/Spinner";

/**
 * A large spinner centred in the space it is given, with the words of what is loading under it.
 */
</script>

<template>
    <div class="flex flex-1 flex-col items-center justify-center gap-3 pb-3 text-center" role="status">
        <Spinner large class="text-brand" />
        <p class="text-field text-text-2"><slot /></p>
    </div>
</template>
