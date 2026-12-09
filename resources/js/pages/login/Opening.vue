<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onMounted } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import type { OpeningJournalPage } from "@generated/types/core";

/**
 * The moment after signing in: a spinner while the journal opens the page the person first asked for.
 */
const props = defineProps<OpeningJournalPage>();

onMounted(() => router.visit(props.address, { replace: true }));
</script>

<template>
    <SetupPageLayout :header="header" :layout="layout">
        <template #mark>
            <span role="status" :aria-label="layout.title" class="text-text-3"><Spinner large /></span>
        </template>
    </SetupPageLayout>
</template>
