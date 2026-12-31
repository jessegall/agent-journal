<script setup lang="ts">
import { computed } from "vue";
import MachineCommands from "./MachineCommands.vue";
import MachineRequestLine from "./MachineRequestLine.vue";
import type { MachineLinesData } from "@generated/types/machines";
import { isAsked } from "@shared/askedActions";
import { usePageError } from "@shared/usePageError";
import type { PageActionData } from "@generated/types/core";

/**
 * What waits for a machine: the line to paste, then the four words of the machine that answered it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    lines: MachineLinesData;
    actions?: PageActionData[];
}>();

const ERRORS = ["machine", "code", "name"].map(usePageError);

// ----------[ Computed ]----------

const isWaiting = computed(() => (props.actions ?? []).some((action) => isAsked(action)));
const refusal = computed(() => ERRORS.map((error) => error.value).find(Boolean) ?? null);

const hasCommands = computed(() =>
    Boolean(
        isWaiting.value || refusal.value || props.lines.program || props.lines.hostsAgents || props.lines.runsProcesses,
    ),
);
</script>

<template>
    <template v-if="hasCommands || lines.request">
        <div data-machine-line>
            <template v-if="hasCommands">
                <MachineCommands :lines="lines" :refusal="refusal" :is-waiting="isWaiting" />
            </template>
            <template v-if="lines.request">
                <MachineRequestLine :request="lines.request" />
            </template>
        </div>
    </template>
</template>
