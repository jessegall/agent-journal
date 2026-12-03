<script setup lang="ts">
import { provideHostProp } from "@shared/hostProp";
import PageHeader from "@components/reader/PageHeader.vue";
import ScrollPage from "@components/reader/ScrollPage.vue";
import type { ShellRequestPage } from "@shared/CoreTypes";
import RequestWindow from "./partials/RequestWindow.vue";

/**
 * One command request with everything its approval binds.
 */
const props = defineProps<{ detail: NonNullable<ShellRequestPage["detail"]> }>();
// The request's detail is what its review form changes: it reloads after one sends.
provideHostProp("detail");

</script>

<template>
    <ScrollPage>
        <PageHeader :title="`Request: ${detail.request.operation}`" />
        <div class="px-4 pb-4"><RequestWindow v-bind="detail" /></div>
    </ScrollPage>
</template>
