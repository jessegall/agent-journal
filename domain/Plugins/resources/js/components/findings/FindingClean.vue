<script setup lang="ts">
import type { PluginRunPageData } from "@generated/types/plugins";
import FindingChecks from "./FindingChecks.vue";
import FindingRules from "./FindingRules.vue";

/**
 * A check that found nothing: the rules it looked at beside the checks before it.
 */

// ----------[ Setup ]----------

defineProps<{
    run: PluginRunPageData;
}>();
</script>

<template>
    <div class="grid flex-1 border-t border-line sm:grid-cols-[1.62fr_1fr]" data-finding-clean>
        <div class="min-w-0 pt-4 pb-6">
            <FindingRules :rules="run.coverage?.checked ?? []" :progress="run.rules" />
        </div>
        <div class="min-w-0 border-line pt-4 pb-6 max-sm:border-t sm:border-l">
            <FindingChecks :checks="run.lastChecks" :shown-id="run.runId" />
        </div>
    </div>
</template>
