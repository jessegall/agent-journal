<script setup lang="ts">
import { computed } from "vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import type { MachineLinesData } from "@generated/types/machines";
import { translate } from "@shared/translate";
import MachineCommand from "./MachineCommand.vue";
import MachineProgramLine from "./MachineProgramLine.vue";

/**
 * What to paste on a machine: each command or why there is none, with the program that is on its way there and why the
 * last try was refused.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    lines: MachineLinesData;
    refusal: string | null;
    isWaiting: boolean;
}>();

// ----------[ Computed ]----------

const commands = computed(() => [props.lines.hostsAgents, props.lines.runsProcesses].filter((line) => line !== null));
</script>

<template>
    <SettingsContent>
        <div class="flex flex-col gap-2 text-field *:m-0">
            <template v-if="refusal">
                <p class="text-tone-warn" data-machine-refusal>{{ refusal }}</p>
            </template>
            <template v-if="isWaiting">
                <p class="text-text-3">{{ translate("machines.frontend.paste") }}</p>
                <TerminalCommand pending />
            </template>
            <template v-else>
                <template v-if="lines.program">
                    <MachineProgramLine :program="lines.program" />
                </template>
                <template v-for="(line, index) in commands" :key="index">
                    <template v-if="line.command">
                        <MachineCommand :command="line.command" :has-no-answer-hint="line === lines.runsProcesses" />
                    </template>
                    <template v-else>
                        <p class="text-text-3">{{ line.notice }}</p>
                    </template>
                </template>
            </template>
        </div>
    </SettingsContent>
</template>
