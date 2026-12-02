<script setup lang="ts">
import Icon from "@library/Icon";

/**
 * Where the journal kept a mark in place of a secret: a dashed masked mark with a lock, never dots that look like a
 * value. Measures: docs/designs/request-log.
 */
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-control border border-dashed border-border-3 px-1 align-[1px] font-sans text-[11px] leading-4 text-text-3"
        data-masked
        ><Icon name="lock" :size="10" />masked</span
    >
</template>
