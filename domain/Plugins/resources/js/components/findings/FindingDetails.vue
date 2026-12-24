<script setup lang="ts">
import Dialog from "@components/dialog/Dialog.vue";
import type { PluginRunPageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginCoverage from "../PluginCoverage.vue";
import PluginFacts from "../PluginFacts.vue";

/**
 * What exactly a check looked at and with which rules.
 */

// ----------[ Setup ]----------

defineProps<{
    run: PluginRunPageData;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <Dialog open size="lg" :title="translate('plugins.frontend.findings.details')" @close="emit('close')">
        <div class="@container flex flex-col gap-2 pt-3.5 pb-4" data-finding-details>
            <PluginFacts :facts="run.facts" class="px-4 @min-[700px]:px-6" />
            <PluginFacts :facts="run.details" code class="px-4 @min-[700px]:px-6" />
            <template v-if="run.coverage"><PluginCoverage :coverage="run.coverage" /></template>
        </div>
    </Dialog>
</template>
