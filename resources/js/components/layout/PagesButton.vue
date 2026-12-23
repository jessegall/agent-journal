<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import { useSidebar } from "@/composables/useSidebar";

/**
 * The way to the pages on a phone, where no sidebar stands beside the page.
 */

// ----------[ Composables ]----------

const page = usePage();
const { toggle } = useSidebar();
</script>

<template>
    <span class="-ml-2 min-[761px]:hidden">
        <IconButton icon="sidebar-expand" size="lg" round :label="page.props.shell.pagesLabel" @click="toggle" />
    </span>
</template>
