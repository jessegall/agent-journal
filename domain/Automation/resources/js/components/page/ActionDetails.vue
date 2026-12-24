<script setup lang="ts">
import type { ChatAutomationData } from "@generated/types/automation";
import PageSection from "./PageSection.vue";

/**
 * What the action of an automation works with, besides its text.
 */

// ----------[ Setup ]----------

defineProps<{
    automation: ChatAutomationData;
}>();
</script>

<template>
    <PageSection :title="automation.actionLabel">
        <dl class="m-0 grid max-w-160 gap-2.5 rounded-xl border border-border bg-raised px-3.5 py-3 text-body">
            <template v-for="(value, label) in automation.actionDetails" :key="label">
                <div>
                    <dt class="text-small text-text-3">{{ label }}</dt>
                    <dd class="m-0 wrap-anywhere whitespace-pre-line text-text" v-text="value" />
                </div>
            </template>
        </dl>
    </PageSection>
</template>
