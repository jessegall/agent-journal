<script setup lang="ts">
import FactList from "@components/list/FactList.vue";

/** The facts and additional details of a log entry. */
</script>

<template>
    <section class="flex flex-col gap-4 px-5 py-4">
        <slot name="before" />
        <FactList fixed-terms><slot /></FactList>
        <slot name="after" />
    </section>
</template>
