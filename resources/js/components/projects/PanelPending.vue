<script setup lang="ts">
import Button from "@components/button/Button.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import HintText from "@components/Text/HintText.vue";
import type { PanelState } from "@shared/usePanelVisit";

/**
 * What one panel of the Add project dialog shows until its values are on the page: a quiet loading line, a retry
 * when the read was lost, and a plain refusal when this viewer may not have it.
 */
defineProps<{ state: PanelState }>();
defineEmits<{ retry: [] }>();
</script>

<template>
    <template v-if="state === 'unavailable'">
        <HintText role="status" data-panel-unavailable>This is not available to you.</HintText>
    </template>
    <template v-else-if="state === 'failed'">
        <HintText role="status" data-panel-failed>Could not load this. Try again.</HintText>
        <Button variant="bordered" size="small" data-panel-retry @click="$emit('retry')">Try again</Button>
    </template>
    <template v-else>
        <InlineLoading data-panel-loading>Loading</InlineLoading>
    </template>
</template>
