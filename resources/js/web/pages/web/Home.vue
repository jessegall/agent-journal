<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@library/EmptyState";

/**
 * Home while no domain makes a page the journal's front, such as with the chat switched off.
 */
setLayoutProps({ title: "Home" });
</script>

<template>
    <EmptyState title="Nothing to show yet" text="Switch the chat on in Settings to talk with your agents here." />
</template>
