<script setup lang="ts">
import CenteredState from "@library/CenteredState";
import Spinner from "@library/Spinner";

/**
 * A large spinner centred in the space it is given, with the words of what is loading under it.
 */
</script>

<template>
    <CenteredState role="status">
        <Spinner large class="text-brand" />
        <p class="text-field text-text-2"><slot /></p>
    </CenteredState>
</template>
