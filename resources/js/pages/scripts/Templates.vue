<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ScriptTemplatesPage } from "@shared/CoreTypes";
import ScriptTemplateReader from "./partials/ScriptTemplateReader.vue";

defineProps<ScriptTemplatesPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(selected)">
        <template v-if="selected" #reader>
            <ScriptTemplateReader :key="selected.key" :reader="selected" />
        </template>
    </ListPageLayout>
</template>
