<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ProfilesPage } from "@shared/CoreTypes";
import ProfileReader from "./partials/ProfileReader.vue";

/**
 * The profiles, each a kind of subagent, as their page object lays them out, and the one the address names read beside
 * them.
 */
defineProps<ProfilesPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(shown)" data-profiles>
        <template v-if="shown" #reader><ProfileReader :key="shown.key" :profile="shown" :skills="skills" :editor="editor" :texts="texts" /></template>
    </ListPageLayout>
</template>
