<script setup lang="ts">
import { setLayoutProps } from '@inertiajs/vue3';
import PageHeader from '@library/PageHeader';
import type { CommandRequestPage } from '@library/CoreTypes';
import RequestWindow from './RequestWindow.vue';

/**
 * One command request with everything its approval binds.
 */
const props = defineProps<{ detail: NonNullable<CommandRequestPage['detail']> }>();

setLayoutProps({ title: `Request: ${props.detail.request.operation}` });
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader :title="`Request: ${detail.request.operation}`" />
        <div class="px-4 pb-4"><RequestWindow v-bind="detail" /></div>
    </div>
</template>
