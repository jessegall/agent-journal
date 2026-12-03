<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { IntegrationsPage } from "@generated/types/integrations";
import GithubReader from "./partials/GithubReader.vue";

/**
 * The services an owner connects, as the page object lays them out, and the one chosen read beside the list.
 */
defineProps<IntegrationsPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="layout.selectedKey !== null" data-integrations>
        <template v-if="layout.selectedKey === 'github'" #reader>
            <GithubReader :github="github" :repositories="repositories" />
        </template>
    </ListPageLayout>
</template>
