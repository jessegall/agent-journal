<script setup lang="ts">
import { translate } from "@shared/translate";

/** The reason and expandable output of a check. */

// ----------[ Setup ]----------

defineProps<{
    output: string;
    reason: string;
}>();
</script>

<template>
    <template v-if="reason">
        <p class="m-0 text-small text-tone-warn" data-check-reason>{{ reason }}</p>
    </template>
    <template v-if="output">
        <details class="min-w-0 text-small" data-check-output>
            <summary class="cursor-pointer text-text-2">{{ translate("automation.frontend.check.output") }}</summary>
            <pre
                class="my-1 max-h-56 overflow-auto rounded-md bg-hover p-3 font-mono text-meta wrap-anywhere whitespace-pre-wrap text-text"
                >{{ output }}</pre
            >
        </details>
    </template>
</template>
