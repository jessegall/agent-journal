<script setup lang="ts">
import ScriptTestCase from "./ScriptTestCase.vue";
import type { ScriptTestPanelData } from "@generated/types/scripts";

/**
 * The cases of a test run, each with what it got and what it expected.
 */

// ----------[ Setup ]----------

defineProps<{
    test: ScriptTestPanelData;
}>();

const emit = defineEmits<{
    line: [line: number];
}>();
</script>

<template>
    <ol class="min-h-0 flex-1 overflow-auto" scroll-region>
        <template v-for="(item, index) in test.items" :key="index">
            <ScriptTestCase :item="item" @line="(line) => emit('line', line)" />
        </template>
    </ol>
</template>
