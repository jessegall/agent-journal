<script setup lang="ts">
import { provideHostProp } from "@library/hostProp";
import { setLayoutProps } from "@inertiajs/vue3";
import PageHeader from "@library/PageHeader";
import ScrollPage from "@library/ScrollPage";
import type { ShellRequestPage } from "@library/CoreTypes";
import RequestWindow from "./RequestWindow.vue";

/**
 * One command request with everything its approval binds.
 */
const props = defineProps<{ detail: NonNullable<ShellRequestPage["detail"]> }>();
// The request's detail is what its review form changes: it reloads after one sends.
provideHostProp("detail");

setLayoutProps({ title: `Request: ${props.detail.request.operation}` });
</script>

<template>
    <ScrollPage>
        <PageHeader :title="`Request: ${detail.request.operation}`" />
        <div class="px-4 pb-4"><RequestWindow v-bind="detail" /></div>
    </ScrollPage>
</template>
