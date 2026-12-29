<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed } from "vue";

/**
 * The titles of the newest notes, below the form of a role.
 */

// ----------[ Computed ]----------

const notes = computed(() => (usePage().props.notes ?? []) as string[]);
</script>

<template>
    <ul class="text-small text-text-3" data-role-notes>
        <li v-for="note in notes" :key="note">{{ note }}</li>
    </ul>
</template>
