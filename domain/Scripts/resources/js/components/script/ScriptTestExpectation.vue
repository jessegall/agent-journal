<script setup lang="ts">
import type { ScriptTestRunData } from "@generated/types/scripts";

/**
 * The commands and exit code a test step expected.
 */
defineProps<{
    step: ScriptTestRunData["scenario"]["steps"][number];
    texts: Record<string, string>;
}>();
</script>

<template>
    <p>
        <span class="text-text-3">{{ texts.testExpected }}</span>
        {{ step.expectedCommands.join(", ") }} · {{ step.expectedExit }}
    </p>
</template>
