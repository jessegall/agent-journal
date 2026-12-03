<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { RulesPage } from "@generated/types/rules";
import RuleReader from "./partials/RuleReader.vue";

/**
 * The rules, as the page object lays them out, and the one chosen read beside the list.
 */
defineProps<RulesPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(selected || missing)" data-rules>
        <template v-if="selected" #reader><RuleReader :rule="selected" /></template>
        <template v-else-if="missing" #reader>
            <EmptyState :icon="missing.icon" :title="missing.title" :text="missing.text" />
        </template>
    </ListPageLayout>
</template>
