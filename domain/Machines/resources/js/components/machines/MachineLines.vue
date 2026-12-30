<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import CodeGrid from "@components/display/CodeGrid.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import type { MachineLinesData } from "@generated/types/machines";
import { isAsked } from "@shared/askedActions";
import { usePageError } from "@shared/usePageError";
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

// ----------[ Composables ]----------

const errors = ["machine", "code", "name"].map(usePageError);

// ----------[ Computed ]----------

const isWaiting = computed(() => (props.actions ?? []).some((action) => isAsked(action)));
const commands = computed(() => [props.lines.hostsAgents, props.lines.runsProcesses].filter((line) => line !== null));
const refusal = computed(() => errors.map((error) => error.value).find(Boolean));
const hasLines = computed(
    () =>
        isWaiting.value ||
        commands.value.length > 0 ||
        Boolean(props.lines.request ?? props.lines.program ?? refusal.value),
);
</script>

<template>
    <template v-if="hasLines">
        <div class="mt-3 mb-2 flex flex-col gap-2" data-machine-line>
            <template v-if="refusal">
                <p class="text-tone-warn" data-machine-refusal>{{ refusal }}</p>
            </template>
            <template v-if="isWaiting">
                <p class="text-text-3">{{ translate("machines.frontend.paste") }}</p>
                <TerminalCommand pending />
            </template>
            <template v-else>
                <template v-if="lines.program">
                    <template v-if="lines.program.retry">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-tone-warn">{{ lines.program.text }}</p>
                            <PageActionButton :action="lines.program.retry" />
                        </div>
                    </template>
                    <template v-else>
                        <p class="text-text-3">{{ lines.program.text }}</p>
                        <TerminalCommand pending />
                    </template>
                </template>
                <template v-for="(line, index) in commands" :key="index">
                    <template v-if="line.command">
                        <p class="text-text-3">{{ translate("machines.frontend.paste") }}</p>
                        <TerminalCommand :command="line.command" />
                    </template>
                    <template v-else>
                        <p class="text-text-3">{{ line.notice }}</p>
                    </template>
                </template>
            </template>
            <template v-if="lines.request">
                <div class="flex flex-col items-start gap-2 border border-line rounded-lg p-3">
                    <template v-if="lines.request.name">
                        <p class="font-medium">{{ lines.request.name }}</p>
                    </template>
                    <p class="text-text-3">{{ lines.request.allowed }}</p>
                    <template v-if="lines.request.from">
                        <p class="text-text-3">
                            {{ translate("machines.frontend.from", { address: lines.request.from }) }}
                        </p>
                    </template>
                    <p>{{ translate("machines.frontend.compare") }}</p>
                    <CodeGrid :codes="lines.request.words" />
                    <PageActionButton :action="lines.request.approve" is-primary />
                </div>
            </template>
        </div>
    </template>
</template>
