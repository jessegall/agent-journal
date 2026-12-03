<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { SkillsPage } from "@shared/CoreTypes";
import SkillReader from "./partials/SkillReader.vue";

/**
 * Every skill, on or off, as its page object lays them out, and the one chosen read beside the list.
 */
defineProps<SkillsPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(shown)" data-skills>
        <template v-if="shown" #reader><SkillReader :reader="shown" /></template>
    </ListPageLayout>
</template>
