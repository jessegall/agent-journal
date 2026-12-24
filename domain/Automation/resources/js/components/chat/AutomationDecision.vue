<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { ChatAutomationData } from "@generated/types/automation";

/**
 * The buttons that settle whether an automation may run, for who may decide on it.
 */

// ----------[ Setup ]----------

defineProps<{
    automation: ChatAutomationData;
}>();
</script>

<template>
    <template v-if="automation.approve || automation.decline">
        <div class="flex flex-wrap gap-2">
            <template v-if="automation.decline">
                <PageActionButton :action="automation.decline" data-automation-decline />
            </template>
            <template v-if="automation.approve">
                <PageActionButton :action="automation.approve" data-automation-approve />
            </template>
        </div>
    </template>
</template>
