<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { MachineLineData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";

/**
 * The line that takes a sign-in over from the machine of the user, the question it asks there, and how long the journal
 * still waits.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: MachineLineData;
    minutes: number;
}>();

const emit = defineEmits<{
    cancel: [];
}>();

// ----------[ Computed ]----------

const waiting = computed(() => translate("journal-links.frontend.machine.waiting", { count: String(props.minutes) }));
</script>

<template>
    <div class="flex flex-col gap-3.5" data-machine-line>
        <ol class="m-0 grid list-none gap-3.5 p-0 text-body text-text">
            <li class="flex gap-2.5">
                <span class="grid size-5.5 flex-none place-items-center rounded-full bg-chip text-small text-text-2">
                    1
                </span>
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <span>{{ translate("journal-links.frontend.machine.run") }}</span>
                    <TerminalCommand :command="line.command" />
                </div>
            </li>
            <li class="flex gap-2.5">
                <span class="grid size-5.5 flex-none place-items-center rounded-full bg-chip text-small text-text-2">
                    2
                </span>
                <span class="min-w-0 flex-1">
                    {{ translate("journal-links.frontend.machine.answer") }}
                    <code class="font-mono text-field wrap-anywhere" data-machine-question>{{ line.question }}</code>
                </span>
            </li>
        </ol>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-field text-text-3">
            <span class="flex items-center gap-2" role="status">
                <Spinner />
                {{ waiting }}
            </span>
            <GhostButton data-machine-cancel @click="emit('cancel')">{{ line.cancel.label }}</GhostButton>
        </div>
    </div>
</template>
