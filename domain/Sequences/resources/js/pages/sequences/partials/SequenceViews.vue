<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { index, runs } from "@generated/routes/sequences";

/**
 * The two views beside the Sequences header, the sequences and the runs, for a caller who may read every owner's runs.
 */
defineProps<{ current: "sequences" | "runs" }>();
</script>

<template>
    <nav class="flex gap-3 px-4 pb-2 text-small" aria-label="Sequences views" data-sequence-views>
        <Link
            :href="index.url()"
            :aria-current="current === 'sequences' ? 'page' : undefined"
            class="aria-[current=page]:font-medium aria-[current=page]:text-text text-text-3"
            >Sequences</Link
        >
        <Link
            :href="runs.url()"
            :aria-current="current === 'runs' ? 'page' : undefined"
            class="aria-[current=page]:font-medium aria-[current=page]:text-text text-text-3"
            >Runs</Link
        >
    </nav>
</template>
