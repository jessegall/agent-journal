<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import CodeGrid from "@components/display/CodeGrid.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import type { MachineLinesData } from "@generated/types/machines";
import { isAsked } from "@shared/askedActions";
import type { PageActionData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * What waits for a machine: the line to paste, then the four words of the machine that answered it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    lines: MachineLinesData;
    actions?: PageActionData[];
}>();

// ----------[ Computed ]----------

const isWaiting = computed(() => (props.actions ?? []).some((action) => isAsked(action)));
const commands = computed(() => [props.lines.hostsAgents, props.lines.runsProcesses].filter((line) => line !== null));
</script>

<template>
    <div
        v-if="isWaiting || commands.length > 0 || lines.request"
        class="mt-3 mb-2 flex flex-col gap-2"
        data-machine-line
    >
        <template v-if="isWaiting">
            <p class="text-text-3">{{ translate("machines.frontend.paste") }}</p>
            <TerminalCommand pending />
        </template>
        <template v-else>
            <template v-for="(line, index) in commands" :key="index">
                <template v-if="line.command">
                    <p class="text-text-3">{{ translate("machines.frontend.paste") }}</p>
                    <TerminalCommand :command="line.command" />
                </template>
                <p v-else class="text-text-3">{{ line.notice }}</p>
            </template>
        </template>
        <div v-if="lines.request" class="flex flex-col items-start gap-2 border border-line rounded-lg p-3">
            <p v-if="lines.request.name" class="font-medium">{{ lines.request.name }}</p>
            <p class="text-text-3">{{ lines.request.allowed }}</p>
            <p v-if="lines.request.from" class="text-text-3">
                {{ translate("machines.frontend.from", { address: lines.request.from }) }}
            </p>
            <p>{{ translate("machines.frontend.compare") }}</p>
            <CodeGrid :codes="lines.request.words" />
            <PageActionButton :action="lines.request.approve" is-primary />
        </div>
    </div>
</template>
