<script setup lang="ts">
import CardValue from "@components/feedback/CardValue.vue";
import ProcessMemory from "@components/feedback/ProcessMemory.vue";
import type { RecordCardValueData } from "@generated/types/chat";

/**
 * The one value of a record's card. Only where a process is shown whole, as in the panel beside the chat, its memory
 * stands behind it.
 */

// ----------[ Setup ]----------

defineProps<{
    value: RecordCardValueData;
    isWhole?: boolean;
}>();
</script>

<template>
    <CardValue :value="value" :is-whole="isWhole">
        <template v-if="isWhole && value.memory" #default>
            ·
            <ProcessMemory :memory="value.memory" :running-id="value.processId" />
        </template>
    </CardValue>
</template>
